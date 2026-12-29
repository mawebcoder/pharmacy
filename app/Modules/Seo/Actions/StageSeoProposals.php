<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use App\Modules\Shared\Support\PersianDigits;
use Dom\HTMLDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Stores changes proposed by the agent as pending proposals, one per record and field (hutana-seo-mcp,
 * seo_stage_metadata_update). Nothing on the site changes until the user confirms in chat (seo_apply_proposals) or
 * an admin approves. Values are cleaned like the admin forms clean them and checked against Google's guidance: no
 * numbers the record does not state, no text copied from another record, internal links only to
 * pages that open and are indexable, and names and slugs that are well formed and unique. All or nothing: if one value breaks a rule, nothing of the call is stored.
 * A health-claim word no longer refuses the value (owner, 2026-12-28): the proposal is staged with the claim_word and
 * ymyl_review flags, so the user sees the word and confirms the wording with a review note when applying.
 */
final readonly class StageSeoProposals
{
    public const int MAX_ITEMS = 20;

    private const int IMAGE_ALT_MIN = 5;

    /** Above this share of identical text, a description counts as copied. */
    private const int COPY_PERCENT = 80;

    private const int COPY_MIN_LENGTH = 80;

    public function __construct(private AppPageRenderer $renderer) {}

    /**
     * @param  list<array{entity_type: string, entity_id: int, updates: array<string, string|null>, rationale: string, requires_medical_review?: bool}>  $items
     * @return list<SeoProposal>
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(array $items, string $proposedBy): array
    {
        if (count($items) > self::MAX_ITEMS) {
            throw SeoProposalRefused::batchTooLarge(self::MAX_ITEMS);
        }

        $rows = [];
        $seen = [];

        foreach ($items as $item) {
            $type = SeoFieldAllowlist::writableType($item['entity_type']);
            $record = SeoFieldAllowlist::find($type, (int) $item['entity_id']);
            $ymyl = ($item['requires_medical_review'] ?? false) || SeoContentRules::needsYmylReview($record);

            foreach ($item['updates'] as $field => $value) {
                SeoFieldAllowlist::assertField($type, (string) $field);
                $after = SeoFieldAllowlist::clean($type, $field, $value);
                $current = SeoFieldAllowlist::value($record, $field);
                $this->check($type, $record, $field, $current, $after, $seen);
                $seen[$type->value.':'.$field][] = $after;
                $rows[] = self::row($type, $record, $field, $current, $after, trim($item['rationale']), $ymyl, $proposedBy);
            }
        }

        return DB::transaction(fn (): array => array_map(fn (array $row): SeoProposal => SeoProposal::query()->create($row), $rows));
    }

    /**
     * A proposal that puts a logged change back (seo_revert_change). Only the allowlist, the column rule and the
     * pending and stale checks apply: the old value was live before.
     *
     * @throws SeoProposalRefused
     */
    public function revert(SeoChange $change, string $proposedBy): SeoProposal
    {
        $type = SeoFieldAllowlist::writableType($change->getEntityType()->value);
        $field = $change->getField();
        SeoFieldAllowlist::assertField($type, $field);
        $record = SeoFieldAllowlist::find($type, $change->getEntityId());
        $current = SeoFieldAllowlist::value($record, $field);

        if ($current !== $change->getAfter()) {
            throw SeoProposalRefused::stale("{$field} changed again after change #{$change->getId()}; read the record and propose the value you want.");
        }

        $this->assertNotPending($type, (int) $record->getKey(), $field);
        SeoFieldAllowlist::validate($type, (int) $record->getKey(), $field, $change->getBefore());

        return SeoProposal::query()->create(self::row($type, $record, $field, $current, $change->getBefore(), "Undo change #{$change->getId()}.", SeoContentRules::needsYmylReview($record), $proposedBy));
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(SeoEntityType $type, Model $record, string $field, ?string $before, ?string $after, string $rationale, bool $ymyl, string $proposedBy): array
    {
        return [
            SeoProposal::COLUMN_ENTITY_TYPE => $type,
            SeoProposal::COLUMN_ENTITY_ID => $record->getKey(),
            SeoProposal::COLUMN_URL => $type->url($record),
            SeoProposal::COLUMN_FIELD => $field,
            SeoProposal::COLUMN_BEFORE => $before,
            SeoProposal::COLUMN_AFTER => $after,
            SeoProposal::COLUMN_RATIONALE => $rationale,
            SeoProposal::COLUMN_FLAGS => self::flags($after, $ymyl),
            SeoProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
            SeoProposal::COLUMN_PROPOSED_BY => $proposedBy,
        ];
    }

    /**
     * The review flags: ymyl_review for health records, and claim_word with it when the value uses a health-claim word.
     *
     * @return list<string>
     */
    private static function flags(?string $after, bool $ymyl): array
    {
        $hasClaim = $after !== null && SeoContentRules::claimWordIn(self::plainText($after)) !== null;

        return array_values(array_filter([
            $ymyl || $hasClaim ? SeoProposal::FLAG_YMYL_REVIEW : null,
            $hasClaim ? SeoProposal::FLAG_CLAIM_WORD : null,
        ]));
    }

    private static function plainText(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /**
     * @param  array<string, list<string|null>>  $seen
     *
     * @throws SeoProposalRefused
     */
    private function check(SeoEntityType $type, Model $record, string $field, ?string $current, ?string $after, array $seen): void
    {
        $id = (int) $record->getKey();

        if ($after === $current) {
            throw SeoProposalRefused::noChange($field);
        }

        $this->assertNotPending($type, $id, $field);
        $isIdentity = in_array($field, SeoFieldAllowlist::IDENTITY_FIELDS, true);

        if ($after === null) {
            if ($isIdentity) {
                throw SeoProposalRefused::validationFailed($field, 'cannot be cleared; propose the new value instead.');
            }

            return;
        }

        $text = self::plainText($after);

        if ($isIdentity && ($problem = SeoContentRules::identityProblem($field, $text)) !== null) {
            throw SeoProposalRefused::validationFailed($field, $problem);
        }

        if ($isIdentity || in_array($field, SeoFieldAllowlist::FIELDS, true)) {
            [$min, $max] = SeoContentRules::lengthRange($field);

            if (mb_strlen($text) < $min || mb_strlen($text) > $max) {
                throw SeoProposalRefused::lengthOutOfRange($field, mb_strlen($text), $min, $max);
            }
        }

        if ($field === SeoFieldAllowlist::FIELD_IMAGE_ALT && mb_strlen($text) < self::IMAGE_ALT_MIN) {
            throw SeoProposalRefused::lengthOutOfRange($field, mb_strlen($text), self::IMAGE_ALT_MIN, 125);
        }

        if ($field === SeoFieldAllowlist::FIELD_TITLE && str_contains($text, 'هوتانا')) {
            throw SeoProposalRefused::validationFailed($field, 'leave out «هوتانا»; the site adds « | هوتانا» to every title.');
        }

        // Before the admin rules, so a taken slug reads as duplicate_value, not as a failed unique rule.
        if ($isIdentity) {
            $this->assertUnique($type, $id, $field, $after, $seen);
        }

        SeoFieldAllowlist::validate($type, $id, $field, $after);

        if (in_array($field, [SeoFieldAllowlist::FIELD_SHORT_DESCRIPTION, SeoFieldAllowlist::FIELD_CONTENT, SeoFieldAllowlist::FIELD_NAME, SeoFieldAllowlist::FIELD_NAME_EN], true)) {
            $this->assertFactsKnown($record, $field, $text);
        }

        if (in_array($field, SeoFieldAllowlist::RICH_FIELDS, true)) {
            $this->assertLinks($after);
        }

        if (in_array($field, SeoFieldAllowlist::CONTENT_FIELDS, true)) {
            $this->assertNotCopied($type, $id, $field, $text);
        } elseif (! $isIdentity) {
            $this->assertUnique($type, $id, $field, $after, $seen);
        }
    }

    /**
     * @throws SeoProposalRefused
     */
    private function assertNotPending(SeoEntityType $type, int $id, string $field): void
    {
        $pending = SeoProposal::query()
            ->where(SeoProposal::COLUMN_ENTITY_TYPE, $type)
            ->where(SeoProposal::COLUMN_ENTITY_ID, $id)
            ->where(SeoProposal::COLUMN_FIELD, $field)
            ->where(SeoProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->value(SeoProposal::COLUMN_ID);

        if ($pending !== null) {
            throw SeoProposalRefused::pendingExists($field, (int) $pending);
        }
    }

    /**
     * Numbers and percentages in a new description must already be in the record's own text: a guard against
     * invented specifications, doses or claims.
     *
     * @throws SeoProposalRefused
     */
    private function assertFactsKnown(Model $record, string $field, string $text): void
    {
        $known = PersianDigits::toLatin(implode(' ', array_map(
            fn (mixed $value): string => strip_tags((string) $value),
            $record instanceof Product
                ? [$record->getNameFa(), $record->getNameEn(), $record->getShortDescription(), $record->getDescription(), $record->getIngredients(), $record->getUsage(), $record->getWarnings(), $record->getSeoTitle(), $record->getSeoDescription()]
                : [$record->getAttribute('name_fa'), $record->getAttribute('name_en'), $record->getAttribute('description'), $record->getAttribute('seo_title'), $record->getAttribute('seo_description')],
        )));
        preg_match_all('/\d+(?:[.\/]\d+)?/', $known, $knownNumbers);
        preg_match_all('/\d+(?:[.\/]\d+)?/', PersianDigits::toLatin($text), $numbers);

        foreach (array_unique($numbers[0]) as $number) {
            if (! in_array($number, $knownNumbers[0], true)) {
                throw SeoProposalRefused::unverifiedFact($field, $number);
            }
        }
    }

    /**
     * Every link in rich text must be a path on this site to a page that opens (200) and is indexable.
     *
     * @throws SeoProposalRefused
     */
    private function assertLinks(string $html): void
    {
        if (! str_contains($html, '<a')) {
            return;
        }

        $document = HTMLDocument::createFromString('<!doctype html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);

        foreach ($document->querySelectorAll('a') as $anchor) {
            $href = trim((string) $anchor->getAttribute('href'));

            try {
                $path = AppPageRenderer::path($href);
            } catch (SeoProposalRefused) {
                throw SeoProposalRefused::linkInvalid($href, 'is not a path on this site');
            }

            if (preg_match('#^/(admin|livewire|account|cart|checkout|login|pay/|payment/)#', $path) === 1) {
                throw SeoProposalRefused::linkInvalid($href, 'points to a page for staff or a single shopper');
            }

            $page = $this->renderer->render($path);

            if ($page->status !== 200) {
                throw SeoProposalRefused::linkInvalid($href, "answers {$page->status}");
            }

            if ($page->isNoindex()) {
                throw SeoProposalRefused::linkInvalid($href, 'leads to a noindex page');
            }
        }
    }

    /**
     * A description mostly identical to another record's is copied, not written for this page.
     *
     * @throws SeoProposalRefused
     */
    private function assertNotCopied(SeoEntityType $type, int $id, string $field, string $text): void
    {
        if (mb_strlen($text) < self::COPY_MIN_LENGTH) {
            return;
        }

        foreach ($type->modelClass()::query()->whereKeyNot($id)->whereNotNull($field)->cursor() as $other) {
            $otherText = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $other->getAttribute($field))));

            if (mb_strlen($otherText) < self::COPY_MIN_LENGTH || abs(mb_strlen($otherText) - mb_strlen($text)) > mb_strlen($text)) {
                continue;
            }

            similar_text($text, $otherText, $percent);

            if ($percent > self::COPY_PERCENT) {
                throw SeoProposalRefused::duplicateContent($field, "{$type->value} #{$other->getKey()}", (int) $percent);
            }
        }
    }

    /**
     * @param  array<string, list<string|null>>  $seen
     *
     * @throws SeoProposalRefused
     */
    private function assertUnique(SeoEntityType $type, int $id, string $field, string $after, array $seen): void
    {
        if (in_array($after, $seen[$type->value.':'.$field] ?? [], true)) {
            throw SeoProposalRefused::duplicateValue($field, 'another item of this call');
        }

        if ($type === SeoEntityType::Media) {
            return;
        }

        $live = $type->modelClass()::query()->whereKeyNot($id)->where($field, $after)->value('id');

        if ($live !== null) {
            throw SeoProposalRefused::duplicateValue($field, "{$type->value} #{$live}");
        }

        $proposed = SeoProposal::query()
            ->where(SeoProposal::COLUMN_ENTITY_TYPE, $type)
            ->where(SeoProposal::COLUMN_FIELD, $field)
            ->where(SeoProposal::COLUMN_AFTER, $after)
            ->where(SeoProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->value(SeoProposal::COLUMN_ID);

        if ($proposed !== null) {
            throw SeoProposalRefused::duplicateValue($field, "pending proposal #{$proposed}");
        }
    }
}

{{--
    Filament 5.12's sidebar item, plus collapsible sub-groups (owner, 2026-12-12): a header of AdminNavigation (an item
    with child items and no page of its own) opens and closes its pages, and starts collapsed unless it holds the page
    being viewed. Compare with vendor/filament/filament/resources/views/components/sidebar/item.blade.php when Filament
    is updated.
--}}
@props([
    'active' => false,
    'activeChildItems' => false,
    'activeIcon' => null,
    'badge' => null,
    'badgeColor' => null,
    'badgeTooltip' => null,
    'childItems' => [],
    'first' => false,
    'grouped' => false,
    'icon' => null,
    'label' => null,
    'last' => false,
    'shouldOpenUrlInNewTab' => false,
    'sidebarCollapsible' => true,
    'subGrouped' => false,
    'subNavigation' => false,
    'url',
])

@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\View\ComponentAttributeBag;
    use Illuminate\Contracts\Support\Htmlable;

    $sidebarCollapsible = $sidebarCollapsible && filament()->isSidebarCollapsibleOnDesktop();
    $tooltip = $label ?? $slot;
    $labelText = ($tooltip instanceof Htmlable) ? trim(html_entity_decode(strip_tags($tooltip->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : $tooltip;
    $isCollapsibleHeader = filled($childItems) && blank($url);
    $childItemsId = 'fi-sidebar-sub-group-items-' . substr(md5((string) $labelText), 0, 8);
    // Collapsed, the chevron points along the reading direction: left in Persian.
    $collapsedChevronRotation = (__('filament-panels::layout.direction') === 'rtl') ? 'rotate(90deg)' : 'rotate(-90deg)';
@endphp

<li
    {{
        $attributes->class([
            'fi-sidebar-item',
            'fi-active' => $active,
            'fi-sidebar-item-has-active-child-items' => $activeChildItems,
            'fi-sidebar-item-has-url' => filled($url),
        ])
    }}
    @if ($isCollapsibleHeader)
        x-data="{ isOpen: @js($activeChildItems) }"
    @endif
>
    <a
        {{ \Filament\Support\generate_href_html($url, $shouldOpenUrlInNewTab) }}
        @if ($active)
            aria-current="page"
        @endif
        @if ($isCollapsibleHeader)
            role="button"
            tabindex="0"
            aria-controls="{{ $childItemsId }}"
            x-bind:aria-expanded="isOpen"
            x-on:click.prevent="isOpen = ! isOpen"
            x-on:keydown.enter.prevent="isOpen = ! isOpen"
            x-on:keydown.space.prevent="isOpen = ! isOpen"
            style="cursor: pointer;"
        @else
            x-on:click="$store.sidebar.isMobile && $store.sidebar.close()"
        @endif
        @if ($sidebarCollapsible && (! $subNavigation))
            x-bind:aria-label="$store.sidebar.isOpen ? null : @js($labelText)"
            x-data="filamentSidebarTooltip"
            x-tooltip="
                getTooltip({
                    content: @js(($tooltip instanceof Htmlable) ? $tooltip->toHtml() : $tooltip),
                    allowHTML: @js($tooltip instanceof Htmlable),
                })
            "
        @endif
        class="fi-sidebar-item-btn"
    >
        @if (filled($icon) && ((! $subGrouped) || ($sidebarCollapsible && (! $subNavigation))))
            {{
                \Filament\Support\generate_icon_html(($active && $activeIcon) ? $activeIcon : $icon, attributes: (new ComponentAttributeBag([
                    'x-show' => ($subGrouped && $sidebarCollapsible) ? '! $store.sidebar.isOpen' : false,
                ]))->class(['fi-sidebar-item-icon']), size: IconSize::Large)
            }}
        @endif

        @if ((blank($icon) && $grouped) || $subGrouped)
            <div
                @if (filled($icon) && $subGrouped && $sidebarCollapsible && (! $subNavigation))
                    x-show="$store.sidebar.isOpen"
                @endif
                class="fi-sidebar-item-grouped-border"
            >
                @if (! $first)
                    <div
                        class="fi-sidebar-item-grouped-border-part-not-first"
                    ></div>
                @endif

                @if (! $last)
                    <div
                        class="fi-sidebar-item-grouped-border-part-not-last"
                    ></div>
                @endif

                <div class="fi-sidebar-item-grouped-border-part"></div>
            </div>
        @endif

        <span
            @if ($sidebarCollapsible && (! $subNavigation))
                x-show="$store.sidebar.isOpen"
                x-transition:enter="fi-transition-enter"
                x-transition:enter-start="fi-transition-enter-start"
                x-transition:enter-end="fi-transition-enter-end"
            @endif
            class="fi-sidebar-item-label"
        >
            {{ $label ?? $slot }}
        </span>

        @if (filled($badge))
            <span
                @if ($sidebarCollapsible && (! $subNavigation))
                    x-show="$store.sidebar.isOpen"
                    x-transition:enter="fi-transition-enter"
                    x-transition:enter-start="fi-transition-enter-start"
                    x-transition:enter-end="fi-transition-enter-end"
                @endif
                class="fi-sidebar-item-badge-ctn"
            >
                <x-filament::badge
                    :color="$badgeColor"
                    :tooltip="$badgeTooltip"
                >
                    {{ $badge }}
                </x-filament::badge>
            </span>
        @endif

        @if ($isCollapsibleHeader)
            {{
                \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ChevronDown, attributes: (new ComponentAttributeBag([
                    'x-show' => $sidebarCollapsible ? '$store.sidebar.isOpen' : false,
                    'x-bind:style' => "{ transform: isOpen ? 'none' : '{$collapsedChevronRotation}' }",
                    'style' => 'margin-inline-start: auto; transition: transform 150ms;' . ($activeChildItems ? '' : " transform: {$collapsedChevronRotation};"),
                ]))->class(['fi-sidebar-item-icon']), size: IconSize::Small)
            }}
        @endif
    </a>

    @if ($childItems && (blank($url) || $active || $activeChildItems))
        <ul
            @if ($isCollapsibleHeader)
                id="{{ $childItemsId }}"
                x-show="isOpen"
                x-collapse.duration.200ms
                @if (! $activeChildItems)
                    x-cloak
                @endif
            @endif
            class="fi-sidebar-sub-group-items"
        >
            @foreach ($childItems as $childItem)
                @php
                    $isChildItemChildItemsActive = $childItem->hasActiveChildItems();
                    $isChildActive = (! $isChildItemChildItemsActive) && $childItem->isActive();
                    $childItemActiveIcon = $childItem->getActiveIcon();
                    $childItemBadge = $childItem->getBadge();
                    $childItemBadgeColor = $childItem->getBadgeColor($childItemBadge);
                    $childItemBadgeTooltip = $childItem->getBadgeTooltip($childItemBadge);
                    $childItemIcon = $childItem->getIcon();
                    $shouldChildItemOpenUrlInNewTab = $childItem->shouldOpenUrlInNewTab();
                    $childItemUrl = $childItem->getUrl();
                    $childItemExtraAttributes = $childItem->getExtraAttributeBag();
                @endphp

                <x-filament-panels::sidebar.item
                    :active="$isChildActive"
                    :active-child-items="$isChildItemChildItemsActive"
                    :active-icon="$childItemActiveIcon"
                    :badge="$childItemBadge"
                    :badge-color="$childItemBadgeColor"
                    :badge-tooltip="$childItemBadgeTooltip"
                    :first="$loop->first"
                    grouped
                    :icon="$childItemIcon"
                    :label="$childItem->getLabel()"
                    :last="$loop->last"
                    :should-open-url-in-new-tab="$shouldChildItemOpenUrlInNewTab"
                    sub-grouped
                    :sub-navigation="$subNavigation"
                    :url="$childItemUrl"
                    :attributes="\Filament\Support\prepare_inherited_attributes($childItemExtraAttributes)"
                />
            @endforeach
        </ul>
    @endif
</li>

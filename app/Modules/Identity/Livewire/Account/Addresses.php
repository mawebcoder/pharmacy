<?php

declare(strict_types=1);

namespace App\Modules\Identity\Livewire\Account;

use App\Modules\Identity\Actions\DeleteAddress;
use App\Modules\Identity\Actions\SaveAddress;
use App\Modules\Identity\Actions\SetDefaultAddress;
use App\Modules\Identity\Data\AddressData;
use App\Modules\Identity\Exceptions\AddressRefused;
use App\Modules\Identity\Http\Requests\SaveAddressRequest;
use App\Modules\Identity\Livewire\Concerns\InteractsWithCustomer;
use App\Modules\Identity\Models\Address;
use App\Modules\Locations\Queries\DeliveryLocations;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use App\Modules\Shared\Support\PersianDigits;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * The address book (roadmap B9.9, D3.3, S20), framed by the Profile module's «آدرس‌ها» page: the customer's addresses
 * as cards (at most 10) with add / edit in a modal, «پیش‌فرض شود» and delete. Provinces and cities are Tipax's, limited to cities with delivery on (admin «شهرها»).
 * Writes go through the address actions. With forCheckout it is the checkout address step (S23): each card offers
 * «ارسال به این آدرس», which tells the page through the «address-picked» event.
 *
 * @property-read Collection<int, Address> $addresses
 * @property-read array<int, array{province: string, city: string}> $places
 */
final class Addresses extends Component
{
    use Interactions;
    use InteractsWithCustomer;
    use ThrottlesForms;

    public bool $showForm = false;

    /** Shown inside the checkout address step (S23): no account frame, «ارسال به این آدرس» on each card. */
    #[Locked]
    public bool $forCheckout = false;

    /** The address chosen for the order (checkout only): picked, else the default. */
    public ?int $selectedId = null;

    public ?int $editingId = null;

    /**
     * The form, keyed by the addresses columns (Address::COLUMN_*).
     *
     * @var array<string, mixed>
     */
    public array $form = [];

    /**
     * @return Collection<int, Address>
     */
    #[Computed]
    public function addresses(): Collection
    {
        return Address::query()
            ->ownedBy($this->customer()->getId())
            ->orderByDesc(Address::COLUMN_IS_DEFAULT)
            ->latest(Address::COLUMN_ID)
            ->get();
    }

    /**
     * Province and city names of the listed addresses, keyed by city id.
     *
     * @return array<int, array{province: string, city: string}>
     */
    #[Computed]
    public function places(): array
    {
        return app(DeliveryLocations::class)->placeNames(array_values($this->addresses->map(fn (Address $address): int => $address->getCityId())->all()));
    }

    public function create(): void
    {
        $customer = $this->customer();
        $this->resetValidation();
        $this->editingId = null;
        $this->form = [
            Address::COLUMN_TITLE => $this->addresses->isEmpty() ? 'خانه' : '',
            Address::COLUMN_RECEIVER_NAME => trim(($customer->getFirstName() ?? '').' '.($customer->getLastName() ?? '')),
            Address::COLUMN_RECEIVER_MOBILE => PersianDigits::toPersian($customer->getMobile()),
            Address::COLUMN_PROVINCE_ID => null,
            Address::COLUMN_CITY_ID => null,
            Address::COLUMN_MAIN_STREET => '',
            Address::COLUMN_SIDE_STREET => '',
            Address::COLUMN_ALLEY => '',
            Address::COLUMN_BLOCK => '',
            Address::COLUMN_FULL_ADDRESS => '',
            Address::COLUMN_PLAQUE => '',
            Address::COLUMN_UNIT => '',
            Address::COLUMN_FLOOR => '',
            Address::COLUMN_POSTAL_CODE => '',
            Address::COLUMN_IS_DEFAULT => $this->addresses->isEmpty(),
        ];
        $this->showForm = true;
    }

    public function edit(int $addressId): void
    {
        $address = $this->ownAddress($addressId);
        $this->resetValidation();
        $this->editingId = $address->getId();
        $this->form = [
            Address::COLUMN_TITLE => $address->getTitle(),
            Address::COLUMN_RECEIVER_NAME => $address->getReceiverName(),
            Address::COLUMN_RECEIVER_MOBILE => PersianDigits::toPersian($address->getReceiverMobile()),
            Address::COLUMN_PROVINCE_ID => $address->getProvinceId(),
            Address::COLUMN_CITY_ID => $address->getCityId(),
            Address::COLUMN_MAIN_STREET => $address->getMainStreet() ?? '',
            Address::COLUMN_SIDE_STREET => $address->getSideStreet() ?? '',
            Address::COLUMN_ALLEY => $address->getAlley() ?? '',
            Address::COLUMN_BLOCK => PersianDigits::toPersian($address->getBlock() ?? ''),
            Address::COLUMN_FULL_ADDRESS => $address->getFullAddress() ?? '',
            Address::COLUMN_PLAQUE => PersianDigits::toPersian($address->getPlaque()),
            Address::COLUMN_UNIT => PersianDigits::toPersian($address->getUnit() ?? ''),
            Address::COLUMN_FLOOR => PersianDigits::toPersian($address->getFloor() ?? ''),
            Address::COLUMN_POSTAL_CODE => PersianDigits::toPersian($address->getPostalCode()),
            Address::COLUMN_IS_DEFAULT => $address->isDefault(),
        ];
        $this->showForm = true;
    }

    /**
     * A new province empties the city.
     */
    public function updated(string $property): void
    {
        if ($property === 'form.'.Address::COLUMN_PROVINCE_ID) {
            $this->form[Address::COLUMN_CITY_ID] = null;
        }
    }

    public function save(SaveAddress $saveAddress): void
    {
        if (! $this->passesFormThrottle('address', 'form.'.Address::COLUMN_TITLE)) {
            return;
        }

        $input = array_map(fn (mixed $value): mixed => $value === '' ? null : $value, $this->form);
        $validator = validator($input, SaveAddressRequest::baseRules($input), [], SaveAddressRequest::attributeNames());

        if ($validator->fails()) {
            throw ValidationException::withMessages(collect($validator->errors()->messages())
                ->mapWithKeys(fn (array $messages, string $key): array => ['form.'.$key => $messages])
                ->all());
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        try {
            $saved = $saveAddress($this->customer(), AddressData::fromArray($validated), $this->editingId === null ? null : $this->ownAddress($this->editingId));
        } catch (AddressRefused $refused) {
            $this->addError('form.'.Address::COLUMN_TITLE, $refused->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->addresses, $this->places);
        $this->toast()->success($this->editingId === null ? 'آدرس اضافه شد' : 'آدرس ذخیره شد', $saved->getTitle())->send();
    }

    public function makeDefault(int $addressId, SetDefaultAddress $setDefault): void
    {
        $setDefault($this->customer(), $this->ownAddress($addressId));
        unset($this->addresses);
        $this->toast()->success('آدرس پیش‌فرض تغییر کرد')->send();
    }

    public function delete(int $addressId, DeleteAddress $deleteAddress): void
    {
        $deleteAddress($this->customer(), $this->ownAddress($addressId));
        unset($this->addresses, $this->places);
        $this->toast()->success('آدرس حذف شد')->send();
    }

    /**
     * Checkout: the customer sends this order to one of their addresses (the page saves it on the cart).
     */
    public function pick(int $addressId): void
    {
        if (! $this->forCheckout || ! Address::query()->ownedBy($this->customer()->getId())->whereKey($addressId)->exists()) {
            return;
        }

        $this->selectedId = $addressId;
        $this->dispatch('address-picked', addressId: $addressId);
    }

    public function render(DeliveryLocations $locations): View
    {
        $provinces = $locations->provinces();

        return view('identity::livewire.account.addresses', [
            'provinces' => $provinces,
            'cities' => $locations->cities(filled($this->form[Address::COLUMN_PROVINCE_ID] ?? null) ? (int) $this->form[Address::COLUMN_PROVINCE_ID] : null),
            'canDeliver' => $provinces !== [],
            'maxAddresses' => Address::MAX_PER_CUSTOMER,
        ]);
    }

    /**
     * Another customer's address is not found (404), never shown or changed.
     */
    private function ownAddress(int $addressId): Address
    {
        return Address::query()->ownedBy($this->customer()->getId())->findOrFail($addressId);
    }
}

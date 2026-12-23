<?php

namespace iEducar\Modules\Addressing;

use App\Models\PersonHasPlace;
use iEducar\Modules\Addressing\Actions\SavePersonAddress;
use iEducar\Modules\Addressing\Data\Address;
use iEducar\Modules\Addressing\Support\PostalCode;

trait LegacyAddressingFields
{
    protected $address;

    protected $number;

    protected $complement;

    protected $neighborhood;

    protected $city_id;

    protected $postal_code;

    protected function loadAddress($person)
    {
        $place = PersonHasPlace::query()
            ->with('place')
            ->where('person_id', $person)
            ->orderBy('type')
            ->first();

        if ($place) {
            $place = $place->place;

            $this->address = $place->address;
            $this->number = $place->number;
            $this->complement = $place->complement;
            $this->neighborhood = $place->neighborhood;
            $this->city_id = $place->city_id;
            $this->postal_code = PostalCode::mask($place->postal_code);
        }
    }

    protected function saveAddress($person, $optionalFields = false)
    {
        (new SavePersonAddress)($person, new Address(
            cityId: $this->city_id,
            address: $this->address,
            number: $this->number,
            complement: $this->complement,
            neighborhood: $this->neighborhood,
            postalCode: $this->postal_code,
        ), acceptsIncomplete: (bool) $optionalFields);
    }

    protected function viewAddress($optionalFields = false, $complementMaxLength = 20)
    {
        $enderecamentoObrigatorio = false;

        $this->campoRotulo('enderecamento', '<b>Endereçamento</b>', '', '', 'Digite um CEP para buscar <br>o endereço completo');

        $searchPostalCode = '<a id="search-postal-code" data-optional="'.$optionalFields.'" href="javascript:void(0)" class="span-busca-cep" style="color: blue; margin-left: 10px;">Preencher automaticamente usando o CEP</a>';
        $notKnowMyPostalCode = '<a href="http://www.buscacep.correios.com.br/sistemas/buscacep/" target="_blank" class="span-busca-cep" style="color: blue; margin-left: 10px;">Não sei meu CEP</a>';
        $loading = '<img id="postal_code_search_loading" src="/intranet/imagens/indicator.gif" style="margin-left: 10px; visibility: hidden">';

        $disabled = !$optionalFields && empty($this->postal_code);

        $this->campoCep(
            'postal_code',
            'CEP',
            $this->postal_code,
            $enderecamentoObrigatorio,
            '-',
            "{$loading} {$searchPostalCode} {$notKnowMyPostalCode}",
            false
        );

        $this->inputsHelper()->text('address', [
            'label' => 'Endereço',
            'disabled' => $disabled,
            'value' => $this->address,
            'required' => $enderecamentoObrigatorio,
        ]);

        $this->inputsHelper()->integer('number', [
            'required' => $enderecamentoObrigatorio,
            'label' => 'Número',
            'disabled' => $disabled,
            'placeholder' => 'Número',
            'value' => $this->number,
            'max_length' => 6,
        ]);

        $this->inputsHelper()->text('complement', [
            'required' => $enderecamentoObrigatorio,
            'label' => 'Complemento',
            'disabled' => $disabled,
            'placeholder' => 'Complemento',
            'value' => $this->complement,
            'max_length' => $complementMaxLength,
        ]);

        $this->inputsHelper()->simpleSearchBairro(
            attrName: '',
            inputOptions: [
                'label' => 'Bairro',
                'disabled' => $disabled,
                'value' => $this->neighborhood,
                'required' => $enderecamentoObrigatorio,
            ],
            helperOptions: [
                'hiddenInputOptions' => [
                    'options' => [
                        'value' => $this->neighborhood,
                    ],
                ],
            ]
        );

        $this->inputsHelper()->simpleSearchMunicipio('city', [
            'required' => $enderecamentoObrigatorio,
            'label' => 'Município',
            'disabled' => $disabled,
        ], [
            'objectName' => 'city',
            'hiddenInputOptions' => [
                'options' => [
                    'value' => $this->city_id,
                ],
            ],
        ]);
    }
}

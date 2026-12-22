/*
 * JavaScript do design system do i-Educar.
 *
 * O Livewire 4 traz o Alpine. Os dois são importados aqui (e não injetados
 * pelo Livewire) para que os comportamentos dos componentes x-ui.* sejam
 * registrados antes de o Alpine iniciar. O layout precisa de
 * @livewireStyles, @livewireScriptConfig e @vite(['resources/css/app.css',
 * 'resources/js/app.js']).
 */

import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { formatarCpf, mascaraCpf } from './ui/cpf';
import { combobox } from './ui/combobox';
import { modal } from './ui/modal';

Alpine.data('uiCpf', mascaraCpf);
Alpine.data('uiCombobox', combobox);
Alpine.data('uiModal', modal);

window.iEducarUi = { formatarCpf };

Livewire.start();

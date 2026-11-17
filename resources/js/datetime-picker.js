import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-datetime-picker]').forEach(input => flatpickr(input, {
        appendTo: input.hasAttribute('data-datetime-inline') ? input.parentElement : input.closest('dialog') || undefined,
        inline: input.hasAttribute('data-datetime-inline'),
        enableTime: true,
        time_24hr: true,
        dateFormat: 'Y-m-d\\TH:i',
        altInput: true,
        altFormat: 'd M Y, H:i',
        locale: {
            firstDayOfWeek: 1
        }
    }));
});

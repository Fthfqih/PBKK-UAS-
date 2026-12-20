import {
    ArrowRightLeft,
    ArrowLeft,
    Ban,
    BookOpen,
    CalendarClock,
    CalendarDays,
    CalendarPlus,
    CalendarOff,
    CalendarRange,
    Check,
    CircleAlert,
    CircleCheck,
    Clock,
    createIcons,
    Eye,
    EyeOff,
    Filter,
    FlaskConical,
    Inbox,
    LayoutDashboard,
    LogIn,
    LogOut,
    MapPin,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Save,
    Send,
    ShieldCheck,
    Trash2,
    UserPlus,
    UsersRound,
    X,
} from 'lucide';

createIcons({
    icons: {
        ArrowRightLeft,
        ArrowLeft,
        Ban,
        BookOpen,
        CalendarClock,
        CalendarDays,
        CalendarPlus,
        CalendarOff,
        CalendarRange,
        Check,
        CircleAlert,
        CircleCheck,
        Clock,
        Eye,
        EyeOff,
        Filter,
        FlaskConical,
        Inbox,
        LayoutDashboard,
        LogIn,
        LogOut,
        MapPin,
        Pencil,
        Plus,
        RotateCcw,
        Search,
        Save,
        Send,
        ShieldCheck,
        Trash2,
        UserPlus,
        UsersRound,
        X,
    },
});

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.dataset.passwordToggle);

    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isVisible = input.type === 'password';
        input.type = isVisible ? 'text' : 'password';
        toggle.setAttribute('aria-label', isVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        toggle.setAttribute('aria-pressed', String(isVisible));
        toggle.innerHTML = `<i data-lucide="${isVisible ? 'eye-off' : 'eye'}" class="size-4"></i>`;
        createIcons({ icons: { Eye, EyeOff }, root: toggle });
    });
});

const bookingForm = document.querySelector('[data-booking-form]');

if (bookingForm) {
    const bookingFields = ['praktikum_id', 'laboratorium_id', 'kelas', 'hari', 'waktu_mulai', 'waktu_selesai']
        .map((name) => bookingForm.elements.namedItem(name));
    const availabilityMessage = document.querySelector('#availability-message');
    const laboratorySelect = bookingForm.querySelector('[data-laboratorium-select]');
    const courseClassFields = ['praktikum_id', 'kelas']
        .map((name) => bookingForm.elements.namedItem(name));
    let availabilityRequest = 0;
    let laboratoryRequest = 0;

    const setAvailabilityMessage = (className, icon, message) => {
        availabilityMessage.className = 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm ' + className;
        availabilityMessage.innerHTML = '<i data-lucide="' + icon + '" class="mt-0.5 size-4 shrink-0"></i><span>' + message + '</span>';
        createIcons({ icons: { CircleAlert, CircleCheck, Clock } });
    };

    const updateLaboratories = async () => {
        const praktikumId = bookingForm.elements.namedItem('praktikum_id').value;
        const kelas = bookingForm.elements.namedItem('kelas').value;

        if (praktikumId === '' || kelas === '') {
            return;
        }

        const requestNumber = ++laboratoryRequest;
        const selectedLaboratory = laboratorySelect.value;
        laboratorySelect.disabled = true;

        try {
            const query = new URLSearchParams({ praktikum_id: praktikumId, kelas });
            const response = await fetch(bookingForm.dataset.laboratoriumsUrl + '?' + query, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (requestNumber !== laboratoryRequest) {
                return;
            }

            laboratorySelect.innerHTML = '<option value="">Pilih laboratorium</option>';

            payload.laboratoriums.forEach((laboratorium) => {
                const option = new Option(laboratorium.nama, laboratorium.id);
                option.selected = String(laboratorium.id) === selectedLaboratory;
                laboratorySelect.add(option);
            });

            if (payload.laboratoriums.length === 0) {
                laboratorySelect.add(new Option('Tidak ada laboratorium yang sesuai', ''));
            }
        } catch {
            if (requestNumber === laboratoryRequest) {
                laboratorySelect.innerHTML = '<option value="">Laboratorium belum dapat dimuat</option>';
            }
        } finally {
            if (requestNumber === laboratoryRequest) {
                laboratorySelect.disabled = false;
                updateAvailability();
            }
        }
    };

    const updateAvailability = async () => {
        const values = Object.fromEntries(bookingFields.map((field) => [field.name, field.value]));

        if (bookingFields.some((field) => field.value === '')) {
            setAvailabilityMessage(
                'border-slate-200 bg-slate-50 text-slate-600',
                'circle-alert',
                'Lengkapi rincian jadwal untuk melihat ketersediaan.',
            );

            return;
        }

        const requestNumber = ++availabilityRequest;

        setAvailabilityMessage(
            'border-slate-200 bg-slate-50 text-slate-600',
            'clock',
            'Memeriksa ketersediaan waktu...',
        );

        try {
            const response = await fetch(bookingForm.dataset.availabilityUrl + '?' + new URLSearchParams(values), {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();

            if (requestNumber !== availabilityRequest) {
                return;
            }

            if (!response.ok) {
                const firstError = Object.values(payload.errors ?? {}).flat()[0] ?? payload.message;

                setAvailabilityMessage('border-red-200 bg-red-50 text-red-800', 'circle-alert', firstError);

                return;
            }

            setAvailabilityMessage(
                payload.available ? 'border-teal-200 bg-teal-50 text-teal-800' : 'border-red-200 bg-red-50 text-red-800',
                payload.available ? 'circle-check' : 'circle-alert',
                payload.message,
            );
        } catch {
            if (requestNumber === availabilityRequest) {
                setAvailabilityMessage(
                    'border-amber-200 bg-amber-50 text-amber-800',
                    'circle-alert',
                    'Ketersediaan belum dapat diperiksa. Anda tetap dapat mengirim booking untuk validasi server.',
                );
            }
        }
    };

    bookingFields.forEach((field) => {
        field.addEventListener('change', updateAvailability);
        field.addEventListener('input', updateAvailability);
    });

    courseClassFields.forEach((field) => {
        field.addEventListener('change', updateLaboratories);
    });

    updateLaboratories();
}

import { installNavigationFeedback, loadDashboard } from './navigation.js';
import { installImportPreview } from './pages/imports.js';
import {
    createIcons, House, ArrowRightLeft, QrCode, MonitorCheck, Store, FileChartColumn,
    Settings, CloudUpload, Database, FileDown, LogOut, ShieldCheck, PanelLeftOpen, Menu,
    Banknote, CirclePause, MonitorSmartphone, X, CircleCheck, ArrowRight, ArrowLeft, LockKeyhole,
    ListFilter, Info, Printer, Eye, EyeOff, ChartPie, ChevronDown,
} from 'lucide';

const iconOptions = {
    nameAttr: 'data-icon',
    attrs: { 'aria-hidden': 'true', 'stroke-width': 1.9 },
    icons: {
        House, ArrowRightLeft, QrCode, MonitorCheck, Store, FileChartColumn,
        Settings, CloudUpload, Database, FileDown, LogOut, ShieldCheck, PanelLeftOpen, Menu,
        Banknote, CirclePause, MonitorSmartphone, X, CircleCheck, ArrowRight, ArrowLeft, LockKeyhole,
        ListFilter, Info, Printer, Eye, EyeOff, ChartPie, ChevronDown,
    },
};

createIcons(iconOptions);
installImportPreview(root => createIcons({ ...iconOptions, root }));

const periodToggle = document.querySelector('.period-toggle');
periodToggle?.addEventListener('click', () => {
    const expanded = periodToggle.getAttribute('aria-expanded') === 'true';
    periodToggle.setAttribute('aria-expanded', String(!expanded));
});

const menuButtons = document.querySelectorAll('[data-open-menu]');
const menu = document.querySelector('#sidebar');
const overlay = document.querySelector('.backdrop');
const page = document.querySelector('.workarea');
let menuOpener;

function setMenu(open, restoreFocus = true) {
    document.body.classList.toggle('menu-open', open);
    menuButtons.forEach(button => button.setAttribute('aria-expanded', String(open)));
    overlay.hidden = !open;
    page.inert = open;
    if (open) menu.querySelector('[data-close-menu]').focus();
    else if (restoreFocus) menuOpener?.focus();
}

if (menu) {
    menuButtons.forEach(button => button.addEventListener('click', () => {
        menuOpener = button;
        setMenu(true);
    }));
    document.querySelectorAll('[data-close-menu]').forEach(el => el.addEventListener('click', () => setMenu(false)));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !overlay.hidden) setMenu(false);
    });
    for (const query of ['(max-width: 720px)', '(min-width: 1024px)']) {
        window.matchMedia(query).addEventListener('change', () => setMenu(false, false));
    }
}

document.querySelector('#reveal')?.addEventListener('click', e => {
    const input = document.querySelector('#password');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    e.currentTarget.setAttribute('aria-pressed', String(show));
    e.currentTarget.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

installNavigationFeedback(restoreFocus => setMenu(false, restoreFocus));
loadDashboard();

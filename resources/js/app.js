// Navigasi halaman halus — main fade-in tiap kali Livewire ganti konten (wire:navigate).
// Keadaan tersembunyi cuma saat JS hidup; reduced-motion dikendalikan di CSS (.page-enter).
document.addEventListener('livewire:navigated', () => {
    const main = document.querySelector('main');
    if (!main) return;

    main.classList.remove('page-enter');
    // Dipaksa reflow supaya animation restart tiap navigate.
    void main.offsetWidth;
    main.classList.add('page-enter');
});

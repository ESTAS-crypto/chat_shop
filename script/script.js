// Carousel functionality
let currentIndex = 0;
let items = [];
let totalItems = 0;
let autoRotate = true;
let autoInterval;

function showItem(index) {
    if (totalItems === 0) {
        console.error('No carousel items found');
        return;
    }
    if (index < 0) index = totalItems - 1;
    if (index >= totalItems) index = 0;
    currentIndex = index;

    const offset = -currentIndex * 100;
    const carouselInner = document.querySelector('.carousel-inner');
    if (carouselInner) {
        carouselInner.style.transform = `translateX(${offset}%)`;
    } else {
        console.error('Carousel inner element not found');
    }
}

function startAutoRotate() {
    if (autoInterval) clearInterval(autoInterval);
    autoInterval = setInterval(() => {
        showItem(currentIndex + 1);
    }, 5000);
}

document.addEventListener('DOMContentLoaded', () => {
    items = document.querySelectorAll('.carousel-item');
    totalItems = items.length;

    if (totalItems > 0) {
        items.forEach(item => {
            item.style.minWidth = '100%';
        });
        console.log('Carousel items initialized:', totalItems);
    } else {
        console.error('No carousel items available to initialize');
    }

    const prevButton = document.querySelector('.carousel-control.prev');
    const nextButton = document.querySelector('.carousel-control.next');

    if (prevButton) {
        prevButton.addEventListener('click', () => {
            showItem(currentIndex - 1);
            if (autoRotate) clearInterval(autoInterval);
        });
    }

    if (nextButton) {
        nextButton.addEventListener('click', () => {
            showItem(currentIndex + 1);
            if (autoRotate) clearInterval(autoInterval);
        });
    }

    const modeToggle = document.createElement('button');
    modeToggle.id = 'mode-toggle';
    modeToggle.textContent = 'Nonaktifkan Rotasi Otomatis';
    modeToggle.style.padding = '10px 20px';
    modeToggle.style.backgroundColor = '#3498db';
    modeToggle.style.color = 'white';
    modeToggle.style.border = 'none';
    modeToggle.style.borderRadius = '5px';
    modeToggle.style.cursor = 'pointer';
    modeToggle.style.margin = '10px 0';

    const mainElement = document.querySelector('main');
    const carouselElement = document.querySelector('.carousel');
    if (mainElement && carouselElement) {
        mainElement.insertBefore(modeToggle, carouselElement.nextSibling);
    }

    modeToggle.addEventListener('click', () => {
        autoRotate = !autoRotate;
        modeToggle.textContent = autoRotate ? 'Nonaktifkan Rotasi Otomatis' : 'Aktifkan Rotasi Otomatis';
        if (autoRotate) {
            startAutoRotate();
        } else {
            clearInterval(autoInterval);
        }
        showItem(currentIndex);
    });

    const themeSwitcher = document.getElementById('theme-switcher');
    if (themeSwitcher) {
        themeSwitcher.addEventListener('click', () => {
            document.body.classList.toggle('dark-theme');
            document.body.classList.toggle('light-theme');
            const header = document.querySelector('header');
            const footer = document.querySelector('footer');
            if (document.body.classList.contains('dark-theme')) {
                header.classList.remove('light-theme');
                header.classList.add('dark-theme');
                footer.classList.remove('light-theme');
                footer.classList.add('dark-theme');
            } else {
                header.classList.remove('dark-theme');
                header.classList.add('light-theme');
                footer.classList.remove('dark-theme');
                footer.classList.add('light-theme');
            }
        });
    }

    document.body.classList.add('light-theme');
    const header = document.querySelector('header');
    if (header) header.classList.add('light-theme');
    const footer = document.querySelector('footer');
    if (footer) footer.classList.add('light-theme');

    showItem(currentIndex);
    if (autoRotate && totalItems > 0) {
        startAutoRotate();
        console.log('Auto rotation started');
    }
});
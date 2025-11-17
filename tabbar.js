document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.footer a');

    links.forEach(link => {
        const linkPath = link.href.split('/').pop();
        if (linkPath === currentPath || (currentPath === '' && linkPath === 'index.php')) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
});
document.addEventListener('DOMContentLoaded', function () {

    const notificationMenu = document.querySelector('.notification-menu');
    const notificationToggle = document.querySelector('.notification-toggle');

    if (notificationMenu && notificationToggle) {

        notificationToggle.addEventListener('click', function (event) {
            event.stopPropagation();
            notificationMenu.classList.toggle('active');
        });

        document.addEventListener('click', function (event) {
            if (!notificationMenu.contains(event.target)) {
                notificationMenu.classList.remove('active');
            }
        });

    }

});
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js');
    });
}

(function () {
    const dialog = document.getElementById('delete-account-dialog');
    const open = document.getElementById('open-delete-account');
    const cancel = document.getElementById('cancel-delete-account');
    if (!dialog || !open || !cancel) return;
    open.addEventListener('click', function () { dialog.showModal(); });
    cancel.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
    });
})();

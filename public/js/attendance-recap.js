const monevDialog = document.getElementById('monevModal');
const activities = document.getElementById('mActivitiesList');
const photoDialog = document.getElementById('photoModal');
const photoTitle = document.getElementById('photoModalTitle');
const photo = document.getElementById('photoModalImg');

document.addEventListener('click', event => {
    const photoButton = event.target.closest('[data-recap-photo]');
    if (photoButton) {
        photoTitle.textContent = photoButton.getAttribute('aria-label');
        photo.alt = photoTitle.textContent;
        photo.src = photoButton.dataset.recapPhoto;
        photoDialog.showModal();
        return;
    }

    const monevButton = event.target.closest('[data-recap-monev]');
    if (monevButton) {
        const template = document.getElementById(monevButton.dataset.recapMonev);
        activities.replaceChildren(template.content.cloneNode(true));
        monevDialog.showModal();
    }
});

photoDialog.addEventListener('close', () => photo.removeAttribute('src'));
monevDialog.addEventListener('close', () => activities.replaceChildren());

for (const dialog of [monevDialog, photoDialog]) {
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
}

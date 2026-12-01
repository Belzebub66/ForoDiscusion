const profileForm = document.querySelector('#profile-form');

if (profileForm) {
    const nameInput = profileForm.querySelector('#profile-name');
    const descriptionInput = profileForm.querySelector('#profile-description');
    const namePreview = document.querySelector('#profile-preview-name');
    const descriptionPreview = document.querySelector('#profile-preview-description');

    const updateProfilePreview = () => {
        namePreview.textContent = nameInput.value.trim() || 'Tu nombre';
        descriptionPreview.textContent = descriptionInput.value.trim()
            || 'Tu descripción aparecerá aquí.';
    };

    profileForm.addEventListener('input', updateProfilePreview);
    updateProfilePreview();
}

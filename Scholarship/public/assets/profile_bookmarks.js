(() => {
    const profile = document.querySelector('#bookmark-profile');
    if (!profile) return;

    const message = document.querySelector('#bookmark-message');
    const dashboard = document.querySelector('#bookmark-dashboard');
    const saved = new Map(Array.from(profile.options, option => [
        option.value, new Set(JSON.parse(option.dataset.saved).map(String))
    ]));
    let pending = false;

    function updateButtons() {
        dashboard.href = 'saved_scholarships.php?profile_id=' + encodeURIComponent(profile.value);
        document.querySelectorAll('[data-bookmark-id]').forEach(button => {
            const isSaved = saved.get(profile.value).has(button.dataset.bookmarkId);
            button.textContent = isSaved ? 'Remove bookmark' : 'Save scholarship';
            button.disabled = pending;
        });
    }

    profile.addEventListener('change', () => {
        message.textContent = '';
        updateButtons();
    });
    document.addEventListener('scholarship-results-rendered', updateButtons);
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-bookmark-id]');
        if (!button || pending) return;

        const profileId = profile.value;
        const scholarshipId = button.dataset.bookmarkId;
        const profileSaved = saved.get(profileId);
        const action = profileSaved.has(scholarshipId) ? 'remove' : 'save';
        if (action === 'remove' && !window.confirm('Remove this bookmark and its application status?')) return;

        pending = true;
        profile.disabled = true;
        message.textContent = '';
        updateButtons();
        try {
            const response = await fetch('save_child_scholarship.php', {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams({
                    profile_id: profileId,
                    scholarship_id: scholarshipId,
                    csrf_token: profile.dataset.csrf,
                    action
                })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message);
            if (result.saved) {
                profileSaved.add(scholarshipId);
            } else {
                profileSaved.delete(scholarshipId);
            }
            message.textContent = result.saved ? 'Scholarship saved.' : 'Bookmark removed.';
        } catch (error) {
            message.textContent = 'Unable to update the bookmark. Refresh and try again.';
        } finally {
            pending = false;
            profile.disabled = false;
            updateButtons();
        }
    });
    updateButtons();
})();

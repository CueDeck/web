document.addEventListener('DOMContentLoaded', () => {
	const form = document.getElementById('host-form');
	if (!form) return;

	const status = document.getElementById('host-status');

	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		if (status) {
			status.textContent = '...';
			status.classList.remove('text-green-500', 'text-red-500');
		}

		try {
			const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
			const data = await response.json().catch(() => ({}));

			if (response.ok && data.ok) {
				if (status) {
					status.textContent = 'OK';
					status.classList.add('text-green-500');
				}
			} else {
				if (status) {
					status.textContent = data.error || 'Erreur';
					status.classList.add('text-red-500');
				}
			}
		} catch (e) {
			if (status) {
				status.textContent = 'Erreur réseau';
				status.classList.add('text-red-500');
			}
		}
	});
});

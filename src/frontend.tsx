// Frontend form runtime
// This will handle form submission and validation on the public site

document.addEventListener('DOMContentLoaded', () => {
  const forms = document.querySelectorAll('.mrf-form-wrapper');

  forms.forEach((wrapper) => {
    const form = wrapper.querySelector('form');
    if (!form) return;

    const formId = wrapper.getAttribute('data-form-id');
    const nonce = wrapper.getAttribute('data-nonce');
    const isAjax = wrapper.getAttribute('data-ajax') === 'true';

    if (!isAjax) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const formData = new FormData(form);
      const data: Record<string, any> = {};

      formData.forEach((value, key) => {
        if (key.startsWith('mrf_')) return;
        data[key] = value;
      });

      try {
        const response = await fetch(`/wp-json/mrf/v1/forms/${formId}/submit`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': nonce || '',
          },
          body: JSON.stringify({ data }),
        });

        const result = await response.json();

        const messagesDiv = form.querySelector('.mrf-messages');
        if (messagesDiv) {
          messagesDiv.textContent = result.message || 'Form submitted successfully!';
          messagesDiv.className = 'mrf-messages ' + (result.success ? 'success' : 'error');
        }

        if (result.success) {
          form.reset();
        }
      } catch (error) {
        console.error('Form submission error:', error);
        const messagesDiv = form.querySelector('.mrf-messages');
        if (messagesDiv) {
          messagesDiv.textContent = 'An error occurred. Please try again.';
          messagesDiv.className = 'mrf-messages error';
        }
      }
    });
  });
});
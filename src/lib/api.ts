const API_URL = (window as any).mrfAdmin?.apiUrl || '/wp-json/mrf/v1';
const NONCE = (window as any).mrfAdmin?.nonce || '';

async function request(endpoint: string, options: RequestInit = {}) {
  const response = await fetch(`${API_URL}${endpoint}`, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      'X-WP-Nonce': NONCE,
      ...options.headers,
    },
  });

  if (!response.ok) {
    throw new Error(`API error: ${response.statusText}`);
  }

  return response.json();
}

export const api = {
  // Forms
  getForms: () => request('/forms'),
  getForm: (id: number) => request(`/forms/${id}`),
  createForm: (title: string) => request('/forms', {
    method: 'POST',
    body: JSON.stringify({ title, status: 'draft' }),
  }),
  updateForm: (id: number, data: any) => request(`/forms/${id}`, {
    method: 'PUT',
    body: JSON.stringify(data),
  }),
  deleteForm: (id: number) => request(`/forms/${id}`, {
    method: 'DELETE',
  }),
  updateFormSchema: (id: number, schema: any) => request(`/forms/${id}/schema`, {
    method: 'PUT',
    body: JSON.stringify({ schema }),
  }),

  // Entries
  getEntries: (formId: number) => request(`/forms/${formId}/entries`),
  getEntry: (id: number) => request(`/entries/${id}`),

  // Integrations
  getIntegrations: () => request('/integrations'),
};
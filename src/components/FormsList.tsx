import { useQuery } from '@tanstack/react-query';
import { Plus, Edit, Trash2 } from 'lucide-react';
import { api } from '../lib/api';

interface FormsListProps {
  onEditForm: (id: number) => void;
}

export function FormsList({ onEditForm }: FormsListProps) {
  const { data, isLoading } = useQuery({
    queryKey: ['forms'],
    queryFn: () => api.getForms(),
  });

  if (isLoading) {
    return <div className="text-center py-8">Loading forms...</div>;
  }

  const forms = data?.items || [];

  return (
    <div>
      <div className="flex justify-between items-center mb-6">
        <h1 className="text-3xl font-bold">My Rocket Forms</h1>
        <a
          href="?page=my-rocket-forms-new"
          className="inline-flex items-center gap-2 px-4 py-2 bg-primary text-primary-foreground rounded-md hover:opacity-90"
        >
          <Plus size={20} />
          Add New Form
        </a>
      </div>

      {forms.length === 0 ? (
        <div className="text-center py-12 bg-muted rounded-lg">
          <p className="text-muted-foreground mb-4">No forms yet. Create your first form!</p>
          <a
            href="?page=my-rocket-forms-new"
            className="inline-flex items-center gap-2 px-4 py-2 bg-primary text-primary-foreground rounded-md hover:opacity-90"
          >
            <Plus size={20} />
            Create Form
          </a>
        </div>
      ) : (
        <div className="bg-white rounded-lg shadow">
          <table className="w-full">
            <thead>
              <tr className="border-b">
                <th className="text-left p-4">Title</th>
                <th className="text-left p-4">Status</th>
                <th className="text-left p-4">Created</th>
                <th className="text-right p-4">Actions</th>
              </tr>
            </thead>
            <tbody>
              {forms.map((form: any) => (
                <tr key={form.id} className="border-b hover:bg-muted/50">
                  <td className="p-4 font-medium">{form.title}</td>
                  <td className="p-4">
                    <span
                      className={`inline-block px-2 py-1 text-xs rounded ${
                        form.status === 'published'
                          ? 'bg-green-100 text-green-800'
                          : 'bg-gray-100 text-gray-800'
                      }`}
                    >
                      {form.status}
                    </span>
                  </td>
                  <td className="p-4 text-sm text-muted-foreground">
                    {new Date(form.created_at).toLocaleDateString()}
                  </td>
                  <td className="p-4">
                    <div className="flex justify-end gap-2">
                      <button
                        onClick={() => onEditForm(form.id)}
                        className="p-2 hover:bg-muted rounded"
                        title="Edit"
                      >
                        <Edit size={16} />
                      </button>
                      <button
                        onClick={() => {
                          if (confirm('Are you sure you want to delete this form?')) {
                            api.deleteForm(form.id);
                          }
                        }}
                        className="p-2 hover:bg-destructive/10 text-destructive rounded"
                        title="Delete"
                      >
                        <Trash2 size={16} />
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
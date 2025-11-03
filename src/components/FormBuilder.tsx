import { useState, useEffect } from 'react';
import { useQuery, useMutation } from '@tanstack/react-query';
import { ArrowLeft, Save } from 'lucide-react';
import { api } from '../lib/api';
import { BuilderCanvas } from './builder/BuilderCanvas';
import { FieldsSidebar } from './builder/FieldsSidebar';
import { Inspector } from './builder/Inspector';
import { useFormStore } from '../store/formStore';

interface FormBuilderProps {
  formId: number | null;
  onBack: () => void;
}

export function FormBuilder({ formId, onBack }: FormBuilderProps) {
  const [isSaving, setIsSaving] = useState(false);
  const { form, setForm } = useFormStore();

  const { data: formData } = useQuery({
    queryKey: ['form', formId],
    queryFn: () => (formId ? api.getForm(formId) : null),
    enabled: !!formId,
  });

  useEffect(() => {
    if (formData) {
      setForm(formData);
    }
  }, [formData, setForm]);

  const saveMutation = useMutation({
    mutationFn: async () => {
      if (!form) return;
      
      if (formId) {
        await api.updateFormSchema(formId, form.schema);
      } else {
        const newForm = await api.createForm(form.title || 'Untitled Form');
        await api.updateFormSchema(newForm.id, form.schema);
      }
    },
    onSuccess: () => {
      alert('Form saved successfully!');
    },
  });

  const handleSave = () => {
    setIsSaving(true);
    saveMutation.mutate();
    setIsSaving(false);
  };

  return (
    <div className="flex flex-col h-screen">
      {/* Header */}
      <div className="flex items-center justify-between px-6 py-4 bg-white border-b">
        <div className="flex items-center gap-4">
          <button
            onClick={onBack}
            className="p-2 hover:bg-muted rounded"
          >
            <ArrowLeft size={20} />
          </button>
          <input
            type="text"
            value={form?.title || ''}
            onChange={(e) => {
              if (form) {
                setForm({ ...form, title: e.target.value });
              }
            }}
            className="text-xl font-semibold border-none focus:outline-none"
            placeholder="Form Title"
          />
        </div>
        <button
          onClick={handleSave}
          disabled={isSaving}
          className="inline-flex items-center gap-2 px-4 py-2 bg-primary text-primary-foreground rounded-md hover:opacity-90 disabled:opacity-50"
        >
          <Save size={20} />
          {isSaving ? 'Saving...' : 'Save'}
        </button>
      </div>

      {/* Builder */}
      <div className="flex flex-1 overflow-hidden">
        <FieldsSidebar />
        <BuilderCanvas />
        <Inspector />
      </div>
    </div>
  );
}
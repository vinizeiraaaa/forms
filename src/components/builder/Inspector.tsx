import { useFormStore } from '../../store/formStore';

export function Inspector() {
  const { selectedField, updateField } = useFormStore();

  if (!selectedField) {
    return (
      <div className="w-80 bg-white border-l p-6">
        <p className="text-muted-foreground text-sm">Select a field to edit its properties</p>
      </div>
    );
  }

  return (
    <div className="w-80 bg-white border-l overflow-auto">
      <div className="p-6 space-y-6">
        <div>
          <h3 className="text-lg font-semibold mb-4">Field Properties</h3>
        </div>

        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-2">Label</label>
            <input
              type="text"
              value={selectedField.label}
              onChange={(e) => updateField(selectedField.id, { label: e.target.value })}
              className="w-full px-3 py-2 border rounded-md"
            />
          </div>

          <div>
            <label className="block text-sm font-medium mb-2">Placeholder</label>
            <input
              type="text"
              value={selectedField.placeholder || ''}
              onChange={(e) => updateField(selectedField.id, { placeholder: e.target.value })}
              className="w-full px-3 py-2 border rounded-md"
            />
          </div>

          <div>
            <label className="block text-sm font-medium mb-2">Description</label>
            <textarea
              value={selectedField.description || ''}
              onChange={(e) => updateField(selectedField.id, { description: e.target.value })}
              className="w-full px-3 py-2 border rounded-md"
              rows={3}
            />
          </div>

          <div>
            <label className="flex items-center gap-2">
              <input
                type="checkbox"
                checked={selectedField.required || false}
                onChange={(e) => updateField(selectedField.id, { required: e.target.checked })}
              />
              <span className="text-sm font-medium">Required</span>
            </label>
          </div>
        </div>
      </div>
    </div>
  );
}
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { GripVertical, Trash2 } from 'lucide-react';
import { useFormStore } from '../../store/formStore';

interface SortableFieldProps {
  field: any;
}

export function SortableField({ field }: SortableFieldProps) {
  const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
    id: field.id,
  });

  const { selectField, removeField, selectedField } = useFormStore();

  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    opacity: isDragging ? 0.5 : 1,
  };

  const isSelected = selectedField?.id === field.id;

  return (
    <div
      ref={setNodeRef}
      style={style}
      onClick={() => selectField(field.id)}
      className={`group relative p-4 border rounded-lg cursor-pointer transition-colors ${
        isSelected ? 'border-primary bg-primary/5' : 'border-border hover:border-primary/50'
      }`}
    >
      <div className="flex items-start gap-3">
        <button
          {...attributes}
          {...listeners}
          className="mt-1 cursor-grab active:cursor-grabbing opacity-0 group-hover:opacity-100"
        >
          <GripVertical size={20} className="text-muted-foreground" />
        </button>

        <div className="flex-1">
          <label className="block text-sm font-medium mb-1">
            {field.label}
            {field.required && <span className="text-destructive ml-1">*</span>}
          </label>

          {field.type === 'text' && (
            <input
              type="text"
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border rounded-md pointer-events-none"
              disabled
            />
          )}

          {field.type === 'email' && (
            <input
              type="email"
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border rounded-md pointer-events-none"
              disabled
            />
          )}

          {field.type === 'textarea' && (
            <textarea
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border rounded-md pointer-events-none"
              rows={3}
              disabled
            />
          )}

          {field.description && (
            <p className="mt-1 text-sm text-muted-foreground">{field.description}</p>
          )}
        </div>

        <button
          onClick={(e) => {
            e.stopPropagation();
            removeField(field.id);
          }}
          className="opacity-0 group-hover:opacity-100 p-1 hover:bg-destructive/10 text-destructive rounded"
        >
          <Trash2 size={16} />
        </button>
      </div>
    </div>
  );
}
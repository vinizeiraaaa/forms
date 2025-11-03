import { DndContext, DragEndEvent } from '@dnd-kit/core';
import { SortableContext, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { useFormStore } from '../../store/formStore';
import { SortableField } from './SortableField';

export function BuilderCanvas() {
  const { form, moveField } = useFormStore();
  const fields = form?.schema?.fields || [];

  const handleDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;
    if (!over || active.id === over.id) return;

    const oldIndex = fields.findIndex((f) => f.id === active.id);
    const newIndex = fields.findIndex((f) => f.id === over.id);

    if (oldIndex !== -1 && newIndex !== -1) {
      moveField(oldIndex, newIndex);
    }
  };

  return (
    <div className="flex-1 overflow-auto p-6 bg-muted/30">
      <div className="max-w-3xl mx-auto">
        <div className="bg-white rounded-lg shadow-sm p-8 min-h-[600px]">
          {fields.length === 0 ? (
            <div className="text-center py-12 text-muted-foreground">
              <p>Drag fields from the sidebar to build your form</p>
            </div>
          ) : (
            <DndContext onDragEnd={handleDragEnd}>
              <SortableContext items={fields.map((f) => f.id)} strategy={verticalListSortingStrategy}>
                <div className="space-y-4">
                  {fields.map((field) => (
                    <SortableField key={field.id} field={field} />
                  ))}
                </div>
              </SortableContext>
            </DndContext>
          )}
        </div>
      </div>
    </div>
  );
}
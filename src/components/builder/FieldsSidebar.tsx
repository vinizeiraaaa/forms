// src/components/FieldsSidebar.tsx
import { Type, Mail, Phone, Hash, Calendar, FileText, CheckSquare, Circle, Upload } from 'lucide-react'
import { useMemo } from 'react'
import { useFormStore } from '../../store/formStore'
import type { Field, FieldType } from '../../store/formStore' // <-- importe os tipos do store

export type LocalFieldType =
  | 'text'
  | 'email'
  | 'tel'
  | 'number'
  | 'textarea'
  | 'select'
  | 'checkbox'
  | 'radio'
  | 'date'
  | 'file'

// mantenho o array de UI igual, só tipando com LocalFieldType para não depender do import circular
const fieldTypes: Array<{ type: LocalFieldType; label: string; icon: any }> = [
  { type: 'text', label: 'Text', icon: Type },
  { type: 'email', label: 'Email', icon: Mail },
  { type: 'tel', label: 'Phone', icon: Phone },
  { type: 'number', label: 'Number', icon: Hash },
  { type: 'textarea', label: 'Textarea', icon: FileText },
  { type: 'select', label: 'Select', icon: Circle },
  { type: 'checkbox', label: 'Checkbox', icon: CheckSquare },
  { type: 'radio', label: 'Radio', icon: Circle },
  { type: 'date', label: 'Date', icon: Calendar },
  { type: 'file', label: 'File', icon: Upload },
]

function genId(prefix = 'field'): string {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return `${prefix}_${crypto.randomUUID()}`
  return `${prefix}_${Date.now()}_${Math.floor(Math.random() * 1e6)}`
}

// ✅ Factory que retorna um Field já estreitado por subtipo
function createFieldByType(type: FieldType): Field {
  const id = genId()

  switch (type) {
    case 'text':
      return {
        id,
        type: 'text',
        label: 'Text Field',
        description: '',
        placeholder: 'Digite aqui...',
        required: false,
      }
    case 'email':
      return {
        id,
        type: 'email',
        label: 'Email Field',
        description: '',
        placeholder: 'voce@exemplo.com',
        required: false,
      }
    case 'tel':
      return {
        id,
        type: 'tel',
        label: 'Phone Field',
        description: '',
        placeholder: '(00) 00000-0000',
        required: false,
      }
    case 'number':
      return {
        id,
        type: 'number',
        label: 'Number Field',
        description: '',
        placeholder: '0',
        required: false,
        min: 0,
        step: 1,
      }
    case 'textarea':
      return {
        id,
        type: 'textarea',
        label: 'Textarea Field',
        description: '',
        placeholder: 'Descreva...',
        required: false,
      }
    case 'select':
      return {
        id,
        type: 'select',
        label: 'Select Field',
        description: '',
        required: false,
        options: [
          { label: 'Opção 1', value: 'opt1' },
          { label: 'Opção 2', value: 'opt2' },
        ],
      }
    case 'checkbox':
      return {
        id,
        type: 'checkbox',
        label: 'Checkbox Field',
        description: '',
        required: false,
        options: [{ label: 'Aceito os termos', value: 'terms' }],
      }
    case 'radio':
      return {
        id,
        type: 'radio',
        label: 'Radio Field',
        description: '',
        required: false,
        options: [
          { label: 'Opção A', value: 'A' },
          { label: 'Opção B', value: 'B' },
        ],
      }
    case 'date':
      return {
        id,
        type: 'date',
        label: 'Date Field',
        description: '',
        required: false,
      }
    case 'file':
      return {
        id,
        type: 'file',
        label: 'File Field',
        description: '',
        required: false,
        accept: '*',
        multiple: false,
        maxSizeMB: 10,
      }
  }
}

export function FieldsSidebar() {
  const addField = useFormStore((s) => s.addField)
  const items = useMemo(() => fieldTypes, [])

  const handleAddField = (type: FieldType) => {
    const field = createFieldByType(type) // <- retorna um `Field` válido
    addField(field)
  }

  return (
    <div className="w-64 bg-white border-r overflow-auto">
      <div className="p-4">
        <h3 className="text-sm font-semibold mb-4 text-muted-foreground uppercase">Fields</h3>
        <div className="space-y-2">
          {items.map((field) => {
            const Icon = field.icon
            return (
              <button
                key={field.type}
                onClick={() => handleAddField(field.type as FieldType)}
                className="w-full flex items-center gap-3 p-3 rounded-lg border hover:bg-muted/50 transition-colors text-left"
                type="button"
              >
                <Icon size={18} className="text-primary" />
                <span className="text-sm font-medium">{field.label}</span>
              </button>
            )
          })}
        </div>
      </div>
    </div>
  )
}
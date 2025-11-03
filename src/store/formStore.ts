// src/store/formStore.ts
import { create } from 'zustand'
import { devtools, persist, createJSONStorage } from 'zustand/middleware'

export type FieldType =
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

export type FormStatus = 'draft' | 'published' | 'archived'

type BaseField = {
  id: string
  type: FieldType
  label: string
  placeholder?: string
  required?: boolean
  description?: string
}

type OptionsField = BaseField & {
  type: 'select' | 'checkbox' | 'radio'
  options: Array<{ label: string; value: string }>
}

type NumberField = BaseField & {
  type: 'number'
  min?: number
  max?: number
  step?: number
}

type FileField = BaseField & {
  type: 'file'
  accept?: string
  multiple?: boolean
  maxSizeMB?: number
}

export type Field =
  | BaseField & { type: 'text' | 'email' | 'tel' | 'textarea' | 'date' }
  | OptionsField
  | NumberField
  | FileField

export interface Form {
  id?: number
  title: string
  status: FormStatus
  schema: {
    fields: Field[]
    settings?: {
      submitButtonText?: string
      [key: string]: any
    }
  }
}

interface FormStore {
  form: Form | null
  selectedField: Field | null
  setForm: (form: Form) => void
  addField: (field: Field) => void
  removeField: (id: string) => void
  updateField: (id: string, updates: Partial<Field>) => void
  selectField: (id: string) => void
  moveField: (fromIndex: number, toIndex: number) => void
}

const initialForm: Form = {
  title: 'Untitled Form',
  status: 'draft',
  schema: {
    fields: [],
    settings: { submitButtonText: 'Submit' },
  },
}

export const useFormStore = create<FormStore>()(
  devtools(
    persist(
      (set, _get) => ({
        form: initialForm,
        selectedField: null,

        setForm: (form) => set({ form }),

        addField: (field) =>
          set((state) => {
            if (!state.form) return state
            return {
              form: {
                ...state.form,
                schema: {
                  ...state.form.schema,
                  fields: [...state.form.schema.fields, field],
                },
              },
            }
          }),

        removeField: (id) =>
          set((state) => {
            if (!state.form) return state
            const nextFields = state.form.schema.fields.filter((f) => f.id !== id)
            return {
              form: {
                ...state.form,
                schema: { ...state.form.schema, fields: nextFields },
              },
              selectedField: state.selectedField?.id === id ? null : state.selectedField,
            }
          }),

        updateField: (id, updates) =>
          set((state) => {
            if (!state.form) return state
            const nextFields = state.form.schema.fields.map((f) =>
              f.id === id ? ({ ...f, ...updates } as Field) : f
            )
            const nextSelected =
              state.selectedField?.id === id ? ({ ...state.selectedField, ...updates } as Field) : state.selectedField
            return {
              form: {
                ...state.form,
                schema: { ...state.form.schema, fields: nextFields },
              },
              selectedField: nextSelected,
            }
          }),

        selectField: (id) =>
          set((state) => {
            const found = state.form?.schema.fields.find((f) => f.id === id) || null
            return { selectedField: found }
          }),

        moveField: (fromIndex, toIndex) =>
          set((state) => {
            const form = state.form
            if (!form) return state

            const fields = [...form.schema.fields]
            const lastIndex = fields.length - 1
            if (
              fromIndex < 0 ||
              toIndex < 0 ||
              fromIndex > lastIndex ||
              toIndex > lastIndex ||
              fromIndex === toIndex
            ) {
              return state
            }

            const [moved] = fields.splice(fromIndex, 1)
            fields.splice(toIndex, 0, moved)

            return {
              form: {
                ...form,
                schema: { ...form.schema, fields },
              },
            }
          }),
      }),
      {
        name: 'my-rocket-forms', // chave do localStorage
        storage: createJSONStorage(() => localStorage),
        partialize: (state) => ({ form: state.form }), // persista só o formulário
      }
    )
  )
)

// Selectors granulares (uso sugerido nos componentes):
export const useFields = () => useFormStore((s) => s.form?.schema.fields ?? [])
export const useSelectedField = () => useFormStore((s) => s.selectedField)
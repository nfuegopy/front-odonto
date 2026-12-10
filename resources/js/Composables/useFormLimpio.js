import { useForm } from "@inertiajs/vue3";

/**
 * useForm de Inertia 1.x toma lo último enviado con éxito como nuevos valores por
 * defecto, así que reset() "recuerda" el envío anterior. `limpiar()` vuelve SIEMPRE a los
 * valores iniciales (para diálogos que se reabren) y borra los errores.
 */
export function useFormLimpio(inicial) {
    const copia = () => JSON.parse(JSON.stringify(inicial));
    const form = useForm(copia());
    form.limpiar = () => {
        form.defaults(copia());
        form.reset();
        form.clearErrors();
        return form;
    };
    return form;
}

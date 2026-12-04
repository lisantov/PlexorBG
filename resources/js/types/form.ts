import type { Form } from '@inertiajs/vue3';

export type FormBindingProps = InstanceType<typeof Form>['$props'];

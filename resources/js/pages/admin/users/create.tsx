import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { create, store } from '@/routes/admin/users';

export default function CreateUser({ status }: { status?: string }) {
    return (
        <>
            <Head title="Create user" />
            <div className="mx-auto w-full max-w-xl space-y-6 p-6 md:p-10">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Create user</h1>
                    <p className="mt-2 text-sm text-muted-foreground">Create an ordinary user account. The user must verify their email after signing in.</p>
                </div>
                {status && <div role="status" className="rounded-md border border-green-300 bg-green-50 p-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200">{status}</div>}
                <Form {...store.form()} resetOnSuccess={['name', 'email', 'password', 'password_confirmation']} disableWhileProcessing className="space-y-5 rounded-xl border bg-card p-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2"><Label htmlFor="name">Name</Label><Input id="name" name="name" autoComplete="off" required /><InputError message={errors.name} /></div>
                            <div className="grid gap-2"><Label htmlFor="email">Email address</Label><Input id="email" name="email" type="email" autoComplete="off" required /><InputError message={errors.email} /></div>
                            <div className="grid gap-2"><Label htmlFor="password">Initial password</Label><PasswordInput id="password" name="password" autoComplete="new-password" required /><InputError message={errors.password} /></div>
                            <div className="grid gap-2"><Label htmlFor="password_confirmation">Confirm password</Label><PasswordInput id="password_confirmation" name="password_confirmation" autoComplete="new-password" required /><InputError message={errors.password_confirmation} /></div>
                            <Button type="submit" disabled={processing}>{processing && <Spinner />} Create user</Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateUser.layout = { breadcrumbs: [{ title: 'Create user', href: create() }] };

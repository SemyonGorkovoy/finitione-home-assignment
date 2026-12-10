import { router, useHttp } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { DEMO_LOGIN } from '@/lib/demo-login';
import { store } from '@/routes/login';
import { useLoginDialog } from '@/stores/login-dialog';

/**
 * Logs a guest in without leaving the page. On success the page reloads its
 * props, so the header, sidebar and prices pick up the customer.
 *
 * The demo has one shared account and no sign-up, so the dialog is just the
 * login form, pre-filled with that account.
 */
export function LoginDialog() {
    const open = useLoginDialog((state) => state.open);
    const setOpen = useLoginDialog((state) => state.setOpen);
    const { data, setData, post, processing, errors, clearErrors, reset } =
        useHttp<{ email: string; password: string; remember: boolean }>({
            ...DEMO_LOGIN,
            remember: false,
        });
    const [failed, setFailed] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setFailed(false);

        post(store.url(), {
            onSuccess: () => {
                setOpen(false);
                toast.success('You are logged in.');
                router.reload();
            },
            onHttpException: () => setFailed(true),
            onNetworkError: () => setFailed(true),
        }).catch(() => {
            // Failures are handled above; a 422 fills `errors`.
        });
    };

    const onOpenChange = (next: boolean) => {
        setOpen(next);

        if (!next) {
            reset();
            clearErrors();
            setFailed(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Log in</DialogTitle>
                    <DialogDescription>
                        Log in to place your order. This demo has one shared
                        account, already filled in. Your cart stays as it is.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-6">
                    <div className="grid gap-2">
                        <Label htmlFor="login-dialog-email">
                            Email address
                        </Label>
                        <Input
                            id="login-dialog-email"
                            type="email"
                            required
                            autoFocus
                            autoComplete="email"
                            placeholder="email@example.com"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="login-dialog-password">Password</Label>
                        <PasswordInput
                            id="login-dialog-password"
                            required
                            autoComplete="current-password"
                            placeholder="Password"
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="flex items-center space-x-3">
                        <Checkbox
                            id="login-dialog-remember"
                            checked={data.remember}
                            onCheckedChange={(checked) =>
                                setData('remember', checked === true)
                            }
                        />
                        <Label htmlFor="login-dialog-remember">
                            Remember me
                        </Label>
                    </div>

                    {failed && (
                        <p className="text-sm text-destructive" role="alert">
                            You couldn't be logged in. Check your connection and
                            try again.
                        </p>
                    )}

                    <Button type="submit" disabled={processing}>
                        {processing && <Spinner />}
                        Log in
                    </Button>
                </form>

                <p className="text-center text-sm text-muted-foreground">
                    Creating/Managing users is disabled for this project.
                </p>
            </DialogContent>
        </Dialog>
    );
}

import { router, useHttp } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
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
import { login, register } from '@/routes';
import { store } from '@/routes/login';
import twoFactor from '@/routes/two-factor';
import { useLoginDialog } from '@/stores/login-dialog';

/**
 * Logs a guest in without leaving the page. Fortify answers this JSON request
 * with `two_factor`; on success the page reloads its props, so the header,
 * sidebar and prices pick up the customer.
 *
 * Registration, passkeys and password resets keep their own pages.
 */
export function LoginDialog() {
    const open = useLoginDialog((state) => state.open);
    const setOpen = useLoginDialog((state) => state.setOpen);
    const { data, setData, post, processing, errors, clearErrors, reset } =
        useHttp<
            { email: string; password: string; remember: boolean },
            { two_factor: boolean }
        >({ ...DEMO_LOGIN, remember: false });
    const [failed, setFailed] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setFailed(false);

        post(store.url(), {
            onSuccess: ({ two_factor }) => {
                setOpen(false);

                if (two_factor) {
                    router.visit(twoFactor.login());

                    return;
                }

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
                        You need an account to place an order. Your cart stays
                        as it is.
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

                {/* These open full auth pages, so the dialog closes. */}
                <div className="grid gap-1 text-center text-sm text-muted-foreground">
                    <p>
                        Don't have an account?{' '}
                        <TextLink
                            href={register()}
                            onClick={() => setOpen(false)}
                        >
                            Sign up
                        </TextLink>
                    </p>
                    <p>
                        <TextLink href={login()} onClick={() => setOpen(false)}>
                            Use a passkey or reset your password
                        </TextLink>
                    </p>
                </div>
            </DialogContent>
        </Dialog>
    );
}

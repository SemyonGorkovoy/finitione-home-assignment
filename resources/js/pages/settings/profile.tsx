import { Head, usePage } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import Heading from '@/components/heading';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

/**
 * The profile, read-only. The live demo has one account that everyone
 * shares, so its name, email and password can't be changed and it can't be
 * deleted; the server has no routes for that either.
 */
export default function Profile() {
    const { user } = usePage().props.auth;

    // Settings pages need a login, so this only covers the type.
    if (user === null) {
        return null;
    }

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="The demo account you are logged in with"
                />

                <div className="grid gap-2">
                    <Label htmlFor="name">Name</Label>
                    <Input id="name" value={user.name} readOnly />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        value={user.email}
                        readOnly
                    />
                </div>

                <p className="flex items-start gap-2 text-sm text-muted-foreground">
                    <Lock className="mt-0.5 size-4 shrink-0" aria-hidden />
                    This is a shared demo account, so it can't be changed or
                    deleted.
                </p>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};

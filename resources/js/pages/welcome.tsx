import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, name } = usePage().props;

    return (
        <>
            <Head title="Bem-vindo" />
            <div className="flex min-h-svh flex-col items-center justify-center gap-8 bg-background p-6 text-center">
                <div className="flex size-16 items-center justify-center rounded-2xl bg-primary text-primary-foreground">
                    <AppLogoIcon className="size-9 fill-current" />
                </div>

                <div className="space-y-2">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {name}
                    </h1>
                    <p className="text-muted-foreground">
                        Acesse sua conta para continuar.
                    </p>
                </div>

                <div className="flex w-full max-w-xs flex-col gap-3">
                    {auth.user ? (
                        <Button asChild size="lg">
                            <Link href={dashboard()}>Ir para o painel</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild size="lg">
                                <Link href={login()}>Entrar</Link>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <Link href={register()}>Criar conta</Link>
                            </Button>
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

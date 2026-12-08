import { Link } from '@inertiajs/react';
import { Boxes, FileText, LayoutGrid, Package, Users } from 'lucide-react';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import KitController from '@/actions/App/Http/Controllers/KitController';
import NotaEntradaController from '@/actions/App/Http/Controllers/NotaEntradaController';
import ProdutoController from '@/actions/App/Http/Controllers/ProdutoController';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavGroup } from '@/types';

const navGroups: NavGroup[] = [
    {
        title: 'Visão geral',
        items: [{ title: 'Painel', href: dashboard(), icon: LayoutGrid }],
    },
    {
        title: 'Catálogo',
        items: [
            {
                title: 'Produtos',
                href: ProdutoController.index(),
                icon: Package,
            },
            { title: 'Kits', href: KitController.index(), icon: Boxes },
        ],
    },
    {
        title: 'Compras',
        items: [
            {
                title: 'Notas de entrada',
                href: NotaEntradaController.index(),
                icon: FileText,
            },
        ],
    },
    {
        title: 'Cadastros',
        items: [
            {
                title: 'Clientes',
                href: ClienteController.index(),
                icon: Users,
            },
        ],
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

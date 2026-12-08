import { Head, Link } from '@inertiajs/react';
import { DollarSign, Receipt, ShoppingCart, Users } from 'lucide-react';
import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { ChartConfig } from '@/components/ui/chart';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';
import { formatMoney } from '@/lib/formatters';
import { dashboard } from '@/routes';

/*
 * Dados FAKE só para demonstrar o layout. Em um projeto real, envie os dados
 * pelo controller (calculados em um Service) e tipe as props com laravel-data.
 */
const faturamento = [
    { mes: 'Jul', receita: 1850000, despesas: 1210000 },
    { mes: 'Ago', receita: 2140000, despesas: 1330000 },
    { mes: 'Set', receita: 1980000, despesas: 1280000 },
    { mes: 'Out', receita: 2560000, despesas: 1420000 },
    { mes: 'Nov', receita: 2830000, despesas: 1510000 },
    { mes: 'Dez', receita: 3120000, despesas: 1640000 },
];

const ultimasVendas = [
    { id: 1, cliente: 'Maria Oliveira', valor: 45990, quando: 'há 12 min' },
    {
        id: 2,
        cliente: 'Padaria Pão Quente LTDA',
        valor: 128000,
        quando: 'há 1 h',
    },
    { id: 3, cliente: 'João Pereira', valor: 8990, quando: 'há 3 h' },
    { id: 4, cliente: 'Construtora Horizonte', valor: 732050, quando: 'ontem' },
];

const chartConfig = {
    receita: { label: 'Receita', color: 'var(--chart-2)' },
    despesas: { label: 'Despesas', color: 'var(--chart-1)' },
} satisfies ChartConfig;

export default function Dashboard() {
    return (
        <>
            <Head title="Painel" />
            <div className="flex flex-col gap-4 p-4 md:gap-6 md:p-6">
                <PageHeader
                    title="Painel"
                    description="Visão geral do negócio (dados de exemplo)."
                    actions={
                        <Button asChild variant="outline">
                            <Link href={ClienteController.index()}>
                                <Users />
                                Ver clientes
                            </Link>
                        </Button>
                    }
                />

                <div className="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                    <StatCard
                        title="Receita do mês"
                        value={formatMoney(3120000)}
                        icon={DollarSign}
                        trend={10.2}
                        description="vs. mês anterior"
                    />
                    <StatCard
                        title="Vendas"
                        value="248"
                        icon={ShoppingCart}
                        trend={4.8}
                        description="vs. mês anterior"
                    />
                    <StatCard
                        title="Ticket médio"
                        value={formatMoney(12580)}
                        icon={Receipt}
                        trend={-2.1}
                        description="vs. mês anterior"
                    />
                    <StatCard
                        title="Novos clientes"
                        value="37"
                        icon={Users}
                        trend={18}
                        description="vs. mês anterior"
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Receita x despesas</CardTitle>
                            <CardDescription>Últimos 6 meses</CardDescription>
                        </CardHeader>
                        <CardContent className="px-2 sm:px-6">
                            <ChartContainer
                                config={chartConfig}
                                className="aspect-auto h-64 w-full"
                            >
                                <AreaChart
                                    data={faturamento}
                                    margin={{ left: 0, right: 8 }}
                                >
                                    <CartesianGrid vertical={false} />
                                    <XAxis
                                        dataKey="mes"
                                        tickLine={false}
                                        axisLine={false}
                                        tickMargin={8}
                                    />
                                    <YAxis
                                        width={48}
                                        tickLine={false}
                                        axisLine={false}
                                        tickFormatter={(value: number) =>
                                            `${Math.round(value / 100000)} mil`
                                        }
                                    />
                                    <ChartTooltip
                                        content={
                                            <ChartTooltipContent
                                                indicator="dot"
                                                formatter={(value, name) => (
                                                    <span className="flex w-full justify-between gap-4">
                                                        <span className="text-muted-foreground">
                                                            {chartConfig[
                                                                name as keyof typeof chartConfig
                                                            ]?.label ?? name}
                                                        </span>
                                                        <span className="font-medium tabular-nums">
                                                            {formatMoney(
                                                                Number(value),
                                                            )}
                                                        </span>
                                                    </span>
                                                )}
                                            />
                                        }
                                    />
                                    <Area
                                        dataKey="despesas"
                                        type="monotone"
                                        fill="var(--color-despesas)"
                                        fillOpacity={0.2}
                                        stroke="var(--color-despesas)"
                                    />
                                    <Area
                                        dataKey="receita"
                                        type="monotone"
                                        fill="var(--color-receita)"
                                        fillOpacity={0.3}
                                        stroke="var(--color-receita)"
                                    />
                                </AreaChart>
                            </ChartContainer>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Últimas vendas</CardTitle>
                            <CardDescription>Hoje e ontem</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y">
                                {ultimasVendas.map((venda) => (
                                    <li
                                        key={venda.id}
                                        className="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {venda.cliente}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {venda.quando}
                                            </p>
                                        </div>
                                        <span className="shrink-0 text-sm font-medium tabular-nums">
                                            {formatMoney(venda.valor)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Painel',
            href: dashboard(),
        },
    ],
};

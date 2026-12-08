import type { LucideIcon } from 'lucide-react';
import { TrendingDown, TrendingUp } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Props = {
    title: string;
    value: string;
    icon?: LucideIcon;
    /** Variação percentual em relação ao período anterior (ex.: 12.5 ou -3). */
    trend?: number;
    description?: string;
    className?: string;
};

/** Card de indicador (KPI) para dashboards. */
export function StatCard({
    title,
    value,
    icon: Icon,
    trend,
    description,
    className,
}: Props) {
    const positive = (trend ?? 0) >= 0;
    const TrendIcon = positive ? TrendingUp : TrendingDown;

    return (
        <Card className={cn('gap-0 py-0', className)}>
            <CardContent className="flex flex-col gap-2 p-4">
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-sm text-muted-foreground">
                        {title}
                    </p>
                    {Icon && (
                        <Icon
                            className="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    )}
                </div>
                <p className="truncate text-xl font-semibold tracking-tight tabular-nums sm:text-2xl">
                    {value}
                </p>
                {(trend !== undefined || description) && (
                    <p className="flex items-center gap-1 text-xs text-muted-foreground">
                        {trend !== undefined && (
                            <span
                                className={cn(
                                    'inline-flex items-center gap-0.5 font-medium',
                                    positive
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-destructive',
                                )}
                            >
                                <TrendIcon
                                    className="size-3"
                                    aria-hidden="true"
                                />
                                {positive ? '+' : ''}
                                {trend.toLocaleString('pt-BR', {
                                    maximumFractionDigits: 1,
                                })}
                                %
                            </span>
                        )}
                        {description && (
                            <span className="truncate">{description}</span>
                        )}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { cn } from "@/lib/utils";
import { ArrowDownIcon, ArrowUpIcon } from "lucide-react";
import { getChangeBadgeVariant } from "@/lib/formatters";

interface StatCardProps {
    title: string;
    value: string;
    subtitle?: string;
    change?: number;
    changePercent?: number;
    icon?: React.ReactNode;
    className?: string;
}

export default function StatCard({
    title,
    value,
    subtitle,
    change,
    changePercent,
    icon,
    className,
}: StatCardProps) {
    const hasChange = typeof change !== 'undefined' && typeof changePercent !== 'undefined';
    const isPositive = (change ?? 0) >= 0;

    return (
        <Card className={cn("overflow-hidden", className)}>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle className="text-sm font-medium">{title}</CardTitle>
                {icon && <div className="text-muted-foreground">{icon}</div>}
            </CardHeader>
            <CardContent>
                <div className="text-2xl font-bold">{value}</div>
                <div className="flex items-center gap-2 mt-1">
                    {hasChange ? (
                        <Badge variant={getChangeBadgeVariant(change ?? 0)} className="px-1 py-0 h-5 text-[10px]">
                            {isPositive ? (
                                <ArrowUpIcon className="mr-0.5 h-3 w-3" />
                            ) : (
                                <ArrowDownIcon className="mr-0.5 h-3 w-3" />
                            ) }
                            {Math.abs(changePercent ?? 0).toFixed(1)}%
                        </Badge>
                    ) : (
                        subtitle && <p className="text-xs text-muted-foreground">{subtitle}</p>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { 
    Area, 
    AreaChart, 
    ResponsiveContainer, 
    Tooltip, 
    XAxis, 
    YAxis,
    CartesianGrid 
} from "recharts";
import { formatDate } from "@/lib/formatters";
import { useState, useEffect } from "react";
import axios from "axios";

interface PortfolioChartProps {
    initialData: { date: string; value: number }[];
    initialPeriod?: string;
    onPeriodChange?: (period: string) => void;
}

export default function PortfolioChart({
    initialData,
    initialPeriod = '30d',
}: PortfolioChartProps) {
    const [data, setData] = useState(initialData);
    const [period, setPeriod] = useState(initialPeriod);
    const [loading, setLoading] = useState(false);

    const fetchHistory = async (newPeriod: string) => {
        setLoading(true);
        try {
            const response = await axios.get('/portfolio/history', {
                params: { period: newPeriod },
            });
            setData(response.data);
            setPeriod(newPeriod);
        } catch (error) {
            console.error('Failed to fetch history:', error);
        } finally {
            setLoading(false);
        }
    };

    const formatYAxis = (value: number) => {
        if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
        if (value >= 1000) return `${(value / 1000).toFixed(1)}k`;
        return value.toString();
    };

    const CustomTooltip = ({ active, payload, label }: any) => {
        if (active && payload && payload.length) {
            return (
                <div className="bg-background border rounded-md p-3 shadow-lg">
                    <p className="text-xs font-semibold">{formatDate(label)}</p>
                    <p className="text-sm font-bold text-primary">
                        {new Intl.NumberFormat('en-US').format(payload[0].value)} RAP
                    </p>
                </div>
            );
        }
        return null;
    };

    return (
        <Card className="col-span-full">
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-7">
                <CardTitle className="text-base font-semibold">Portfolio Value History</CardTitle>
                <Tabs value={period} onValueChange={fetchHistory}>
                    <TabsList className="h-8">
                        <TabsTrigger value="7d" className="text-xs px-2.5 h-7">7D</TabsTrigger>
                        <TabsTrigger value="30d" className="text-xs px-2.5 h-7">30D</TabsTrigger>
                        <TabsTrigger value="90d" className="text-xs px-2.5 h-7">90D</TabsTrigger>
                        <TabsTrigger value="1y" className="text-xs px-2.5 h-7">1Y</TabsTrigger>
                        <TabsTrigger value="all" className="text-xs px-2.5 h-7">All</TabsTrigger>
                    </TabsList>
                </Tabs>
            </CardHeader>
            <CardContent>
                <div className={`h-[300px] w-full transition-opacity duration-300 ${loading ? 'opacity-50' : 'opacity-100'}`}>
                    {data.length > 0 ? (
                        <ResponsiveContainer width="100%" height="100%">
                            <AreaChart data={data}>
                                <defs>
                                    <linearGradient id="colorValue" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="5%" stopColor="hsl(var(--primary))" stopOpacity={0.1} />
                                        <stop offset="95%" stopColor="hsl(var(--primary))" stopOpacity={0} />
                                    </linearGradient>
                                </defs>
                                <CartesianGrid vertical={false} strokeDasharray="3 3" className="stroke-muted" />
                                <XAxis 
                                    dataKey="date" 
                                    tickFormatter={(str) => {
                                        const date = new Date(str);
                                        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                                    }}
                                    minTickGap={30}
                                    tick={{ fontSize: 10, fill: 'hsl(var(--muted-foreground))' }}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <YAxis 
                                    tickFormatter={formatYAxis}
                                    tick={{ fontSize: 10, fill: 'hsl(var(--muted-foreground))' }}
                                    axisLine={false}
                                    tickLine={false}
                                />
                                <Tooltip content={<CustomTooltip />} />
                                <Area 
                                    type="monotone" 
                                    dataKey="value" 
                                    stroke="hsl(var(--primary))" 
                                    strokeWidth={2}
                                    fillOpacity={1} 
                                    fill="url(#colorValue)" 
                                />
                            </AreaChart>
                        </ResponsiveContainer>
                    ) : (
                        <div className="flex flex-col items-center justify-center h-full text-muted-foreground gap-2">
                            <p className="text-sm">Sync your portfolio to start tracking value history</p>
                        </div>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}

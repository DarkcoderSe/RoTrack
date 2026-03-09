import AppLayout from "@/layouts/app-layout";
import { Head, Link } from "@inertiajs/react";
import { 
    Breadcrumb, 
    BreadcrumbItem, 
    BreadcrumbLink, 
    BreadcrumbList, 
    BreadcrumbPage, 
    BreadcrumbSeparator 
} from "@/components/ui/breadcrumb";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { 
    Line, 
    LineChart, 
    ResponsiveContainer, 
    Tooltip, 
    XAxis, 
    YAxis,
    CartesianGrid 
} from "recharts";
import { formatRAP, formatDate } from "@/lib/formatters";
import ItemThumbnail from "@/components/portfolio/ItemThumbnail";
import { LockIcon, TrendingUpIcon, InfoIcon } from "lucide-react";

interface ItemDetailProps {
    item: {
        roblox_item_id: string;
        name: string;
        rap: number;
        thumbnail_url?: string | null;
        quantity: number;
        is_limited: boolean;
        is_limited_unique: boolean;
        serial_number?: string | null;
        original_price?: number | null;
        asset_stock?: number | null;
    };
    history: { date: string; value: number }[];
}

export default function ItemDetail({ item, history }: ItemDetailProps) {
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
        <AppLayout breadcrumbs={[
            { title: 'Dashboard', href: '/dashboard' }, 
            { title: 'My Collection', href: '/portfolio/items' },
            { title: item.name, href: `/portfolio/items/${item.roblox_item_id}` }
        ]}>
            <Head title={item.name} />

            <div className="flex flex-col gap-8 p-4 md:p-8">
                {/* Breadcrumbs */}
                <Breadcrumb>
                    <BreadcrumbList>
                        <BreadcrumbItem>
                            <BreadcrumbLink asChild>
                                <Link href="/dashboard">Dashboard</Link>
                            </BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbLink asChild>
                                <Link href="/portfolio/items">My Collection</Link>
                            </BreadcrumbLink>
                        </BreadcrumbItem>
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbPage>{item.name}</BreadcrumbPage>
                        </BreadcrumbItem>
                    </BreadcrumbList>
                </Breadcrumb>

                <div className="grid gap-8 lg:grid-cols-5">
                    {/* Left Column - Item Info */}
                    <div className="lg:col-span-2 flex flex-col gap-6">
                        <Card className="overflow-hidden">
                            <div className="aspect-square relative flex items-center justify-center bg-accent/10">
                                <ItemThumbnail 
                                    src={item.thumbnail_url} 
                                    name={item.name} 
                                    size="xl" 
                                    className="h-full w-full rounded-none" 
                                />
                            </div>
                            <CardContent className="p-6">
                                <div className="flex flex-col gap-4">
                                    <div>
                                        <h1 className="text-2xl font-bold">{item.name}</h1>
                                        <div className="flex flex-wrap gap-2 mt-2">
                                            {item.is_limited && <Badge variant="outline">Limited</Badge>}
                                            {item.is_limited_unique && (
                                                <Badge variant="warning" className="bg-yellow-500 text-white border-0">Limited Unique</Badge>
                                            )}
                                            {item.serial_number && <Badge variant="secondary">Serial #{item.serial_number}</Badge>}
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-2 gap-4 pt-4 border-t">
                                        <div>
                                            <p className="text-xs text-muted-foreground uppercase font-semibold">Current RAP</p>
                                            <p className="text-lg font-bold">{formatRAP(item.rap)}</p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground uppercase font-semibold">Quantity Owned</p>
                                            <p className="text-lg font-bold">{item.quantity}</p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground uppercase font-semibold">Original Price</p>
                                            <p className="text-lg font-bold">{item.original_price ? formatRAP(item.original_price) : 'N/A'}</p>
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground uppercase font-semibold">Asset Stock</p>
                                            <p className="text-lg font-bold">{item.asset_stock ? item.asset_stock.toLocaleString() : 'Unlimited'}</p>
                                        </div>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* Prediction Placeholder */}
                        <Card className="bg-accent/5 border-dashed">
                            <CardContent className="p-8 flex flex-col items-center justify-center text-center gap-4">
                                <div className="h-12 w-12 rounded-full bg-accent/10 flex items-center justify-center">
                                    <LockIcon className="h-6 w-6 text-muted-foreground" />
                                </div>
                                <div>
                                    <h3 className="font-semibold">AI Predicted Value</h3>
                                    <p className="text-sm text-muted-foreground mt-1">Our AI models will predict the value of this item in the next 7 days.</p>
                                </div>
                                <Badge variant="secondary" className="uppercase text-[10px]">Phase 4 - Coming Soon</Badge>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Right Column - Charts & Holdings */}
                    <div className="lg:col-span-3 flex flex-col gap-6">
                        {/* Price History Chart */}
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base font-semibold">Price History (Last 90 Days)</CardTitle>
                                <TrendingUpIcon className="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="h-[350px] w-full mt-4">
                                    {history.length > 0 ? (
                                        <ResponsiveContainer width="100%" height="100%">
                                            <LineChart data={history}>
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
                                                <Line 
                                                    type="monotone" 
                                                    dataKey="value" 
                                                    stroke="hsl(var(--primary))" 
                                                    strokeWidth={2}
                                                    dot={false}
                                                    activeDot={{ r: 4 }}
                                                />
                                            </LineChart>
                                        </ResponsiveContainer>
                                    ) : (
                                        <div className="flex flex-col items-center justify-center h-full text-muted-foreground gap-2">
                                            <InfoIcon className="h-8 w-8 opacity-20" />
                                            <p className="text-sm">Price history will appear after a few syncs</p>
                                        </div>
                                    )}
                                </div>
                            </CardContent>
                        </Card>

                        {/* Holdings Details */}
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base font-semibold">Your Holdings</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="flex items-center justify-between p-4 bg-accent/5 rounded-lg">
                                    <div className="flex flex-col gap-1">
                                        <p className="text-xs text-muted-foreground uppercase font-semibold">Total Value</p>
                                        <p className="text-xl font-bold">{formatRAP(item.rap * item.quantity)}</p>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-xs text-muted-foreground uppercase font-semibold">Holding</p>
                                        <p className="text-xl font-bold">{item.quantity} unit{item.quantity > 1 ? 's' : ''}</p>
                                    </div>
                                </div>
                                {item.serial_number && (
                                    <div className="mt-4 p-4 border rounded-lg flex items-center justify-between">
                                        <span className="text-sm font-medium">Instance Serial Number</span>
                                        <Badge variant="secondary" className="font-mono">#{item.serial_number}</Badge>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

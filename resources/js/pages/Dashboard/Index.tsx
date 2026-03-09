import AppLayout from "@/layouts/app-layout";
import { Head, Link, router } from "@inertiajs/react";
import StatCard from "@/components/portfolio/StatCard";
import PortfolioChart from "@/components/portfolio/PortfolioChart";
import ItemCard from "@/components/portfolio/ItemCard";
import SyncButton from "@/components/portfolio/SyncButton";
import { formatRAP, formatChange } from "@/lib/formatters";
import { 
    Alert, 
    AlertDescription, 
    AlertTitle 
} from "@/components/ui/alert";
import { 
    BoxIcon, 
    InfoIcon, 
    TrendingUpIcon, 
    ClockIcon,
    AlertTriangleIcon,
    ExternalLinkIcon
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

interface DashboardProps {
    summary: {
        total_value: number;
        total_items: number;
        unique_items: number;
        value_change_24h: number;
        value_change_7d: number;
        value_change_percent_24h: number;
        value_change_percent_7d: number;
        last_synced_at: string | null;
        inventory_private: boolean;
        sync_status: 'idle' | 'syncing' | 'success' | 'failed' | 'private';
    };
    topItems: any[];
    history: any[];
    needsSync: boolean;
}

export default function Dashboard({ summary, topItems, history, needsSync }: DashboardProps) {
    const onSyncComplete = () => {
        router.reload({ only: ['summary', 'topItems', 'history', 'needsSync'] });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/dashboard' }]}>
            <Head title="Portfolio Dashboard" />

            <div className="flex flex-col gap-8 p-4 md:p-8">
                {/* Top Stats Bar */}
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        title="Total Portfolio Value"
                        value={formatRAP(summary.total_value)}
                        change={summary.value_change_24h}
                        changePercent={summary.value_change_percent_24h}
                        icon={<TrendingUpIcon className="h-4 w-4" />}
                    />
                    <StatCard
                        title="Unique Limiteds"
                        value={summary.unique_items.toString()}
                        subtitle={`${summary.total_items} total items`}
                        icon={<BoxIcon className="h-4 w-4" />}
                    />
                    <StatCard
                        title="7-Day Change"
                        value={formatChange(summary.value_change_7d)}
                        change={summary.value_change_7d}
                        changePercent={summary.value_change_percent_7d}
                        icon={<ClockIcon className="h-4 w-4" />}
                    />
                    <Card className="flex flex-col justify-between">
                        <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                            <CardTitle className="text-sm font-medium">Last Synced</CardTitle>
                            <SyncButton 
                                syncStatus={summary.sync_status} 
                                lastSyncedAt={summary.last_synced_at}
                                onSyncComplete={onSyncComplete}
                            />
                        </CardHeader>
                    </Card>
                </div>

                {/* Sync & Private Banners */}
                <div className="flex flex-col gap-4">
                    {summary.inventory_private && (
                        <Alert variant="warning" className="bg-orange-50 border-orange-200 dark:bg-orange-950/20 dark:border-orange-900">
                            <AlertTriangleIcon className="h-4 w-4 text-orange-600" />
                            <AlertTitle className="text-orange-800 dark:text-orange-400">Inventory Private</AlertTitle>
                            <AlertDescription className="text-orange-700 dark:text-orange-500">
                                Your Roblox inventory is set to private. Go to Roblox Settings → Privacy → Inventory → set to Everyone, then sync again.
                                <Button variant="link" className="h-auto p-0 ml-2 text-orange-800 dark:text-orange-400 font-semibold" asChild>
                                    <a href="https://www.roblox.com/my/account#!/privacy" target="_blank" rel="noopener noreferrer">
                                        Roblox Settings <ExternalLinkIcon className="ml-1 h-3 w-3" />
                                    </a>
                                </Button>
                            </AlertDescription>
                        </Alert>
                    )}

                    {(needsSync || summary.sync_status === 'failed') && !summary.inventory_private && (
                        <Alert className="bg-primary/5 border-primary/20">
                            <InfoIcon className="h-4 w-4 text-primary" />
                            <AlertTitle>Sync Required</AlertTitle>
                            <AlertDescription className="flex items-center justify-between gap-4">
                                <span>Your portfolio data may be outdated. Sync now to get the latest RAP values and items.</span>
                                <SyncButton 
                                    syncStatus={summary.sync_status} 
                                    lastSyncedAt={summary.last_synced_at}
                                    onSyncComplete={onSyncComplete}
                                />
                            </AlertDescription>
                        </Alert>
                    )}
                </div>

                {/* Main Content Grid */}
                <div className="grid gap-8 lg:grid-cols-3">
                    {/* Chart - Spans 2 columns */}
                    <div className="lg:col-span-2">
                        <PortfolioChart initialData={history} initialPeriod="30d" />
                    </div>

                    {/* Top Items - 1 column */}
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-base font-semibold">Your Top Items</CardTitle>
                            <Button variant="link" size="sm" asChild>
                                <Link href="/portfolio/items">View All</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <div className="flex flex-col gap-3">
                                {topItems.length > 0 ? (
                                    topItems.map((item) => (
                                        <ItemCard key={item.roblox_item_id} item={item} />
                                    ))
                                ) : (
                                    <div className="py-8 text-center text-muted-foreground text-sm">
                                        No items found. Sync your portfolio to get started.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {/* Quick Actions */}
                <div className="flex flex-wrap gap-4 items-center">
                    <Button variant="outline" size="sm" asChild>
                        <Link href="/portfolio/items">View All Items</Link>
                    </Button>
                    <Button variant="ghost" size="sm" disabled className="text-muted-foreground opacity-50 cursor-not-allowed">
                        Analyze a Trade (Coming Soon)
                    </Button>
                </div>
            </div>
        </AppLayout>
    );
}

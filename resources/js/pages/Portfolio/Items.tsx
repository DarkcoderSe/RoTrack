import AppLayout from "@/layouts/app-layout";
import { Head, Link, router } from "@inertiajs/react";
import ItemCard from "@/components/portfolio/ItemCard";
import { Input } from "@/components/ui/input";
import { 
    Select, 
    SelectContent, 
    SelectItem, 
    SelectTrigger, 
    SelectValue 
} from "@/components/ui/select";
import { Button } from "@/components/ui/button";
import { 
    Pagination, 
    PaginationContent, 
    PaginationItem, 
    PaginationLink, 
    PaginationNext, 
    PaginationPrevious 
} from "@/components/ui/pagination";
import { SearchIcon, BoxIcon } from "lucide-react";
import { useState, useEffect } from "react";
import { useDebounce } from "@/hooks/use-debounce";

interface ItemsProps {
    items: {
        data: any[];
        links: any[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        search?: string;
        sort?: string;
        direction?: string;
    };
}

export default function Items({ items, filters }: ItemsProps) {
    const [search, setSearch] = useState(filters.search || '');
    const debouncedSearch = useDebounce(search, 500);
    const itemsIndexUrl = '/portfolio/items';

    useEffect(() => {
        const currentSearch = filters.search || '';
        if (debouncedSearch !== currentSearch) {
            router.get(itemsIndexUrl, {
                ...filters, 
                search: debouncedSearch || undefined, 
                page: 1 
            }, {
                preserveState: true,
                replace: true,
            });
        }
    }, [debouncedSearch]);

    const handleSortChange = (value: string) => {
        router.get(itemsIndexUrl, { ...filters, sort: value, page: 1 }, {
            preserveState: true,
        });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/dashboard' }, { title: 'My Collection', href: '/portfolio/items' }]}>
            <Head title="My Collection" />

            <div className="flex flex-col gap-8 p-4 md:p-8">
                {/* Header & Filters */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">My Collection</h1>
                        <p className="text-muted-foreground">You own {items.total} unique limited items.</p>
                    </div>
                    <div className="flex flex-col sm:flex-row items-center gap-3">
                        <div className="relative w-full sm:w-64">
                            <SearchIcon className="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input
                                placeholder="Search items..."
                                className="pl-9"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                        </div>
                        <Select value={filters.sort || 'rap'} onValueChange={handleSortChange}>
                            <SelectTrigger className="w-full sm:w-[150px]">
                                <SelectValue placeholder="Sort by" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="rap">By Value</SelectItem>
                                <SelectItem value="name">By Name</SelectItem>
                                <SelectItem value="quantity">By Quantity</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {/* Items Grid */}
                {items.data.length > 0 ? (
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        {items.data.map((item) => (
                            <ItemCard key={item.id} item={item} />
                        ))}
                    </div>
                ) : (
                    <div className="flex flex-col items-center justify-center py-20 border-2 border-dashed rounded-lg bg-accent/5">
                        <BoxIcon className="h-12 w-12 text-muted-foreground mb-4 opacity-20" />
                        <h3 className="text-lg font-semibold">No limited items found</h3>
                        <p className="text-muted-foreground max-w-xs text-center mt-1">
                            {filters.search ? "Try adjusting your search terms." : "You don't own any limited items yet or haven't synced your portfolio."}
                        </p>
                        {!filters.search && (
                            <Button className="mt-6" asChild>
                                <Link href="/dashboard">Go to Dashboard</Link>
                            </Button>
                        )}
                    </div>
                )}

                {/* Pagination */}
                {items.last_page > 1 && (
                    <div className="mt-8">
                        <Pagination>
                            <PaginationContent>
                                {items.current_page > 1 && (
                                    <PaginationItem>
                                        <PaginationPrevious href={items.links[0].url} />
                                    </PaginationItem>
                                )}
                                
                                <div className="hidden sm:flex items-center">
                                    {items.links.slice(1, -1).map((link, i) => (
                                        <PaginationItem key={i}>
                                            <PaginationLink 
                                                href={link.url} 
                                                isActive={link.active}
                                            >
                                                {link.label}
                                            </PaginationLink>
                                        </PaginationItem>
                                    ))}
                                </div>

                                <div className="sm:hidden flex items-center text-sm text-muted-foreground px-4">
                                    Page {items.current_page} of {items.last_page}
                                </div>

                                {items.current_page < items.last_page && (
                                    <PaginationItem>
                                        <PaginationNext href={items.links[items.links.length - 1].url} />
                                    </PaginationItem>
                                )}
                            </PaginationContent>
                        </Pagination>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}

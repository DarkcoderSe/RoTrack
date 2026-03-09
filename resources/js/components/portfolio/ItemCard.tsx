import { Badge } from "@/components/ui/badge";
import { Card, CardContent } from "@/components/ui/card";
import { formatRAP, getChangeBadgeVariant } from "@/lib/formatters";
import ItemThumbnail from "./ItemThumbnail";
import { Link } from "@inertiajs/react";

interface ItemCardProps {
    item: {
        roblox_item_id: string;
        name: string;
        rap: number;
        thumbnail_url?: string | null;
        quantity: number;
        value_change?: number;
        is_limited_unique?: boolean;
        serial_number?: string | null;
    };
    onClick?: () => void;
}

export default function ItemCard({ item, onClick }: ItemCardProps) {
    return (
        <Link href={`/portfolio/items/${item.roblox_item_id}`}>
            <Card className="hover:bg-accent/50 transition-colors cursor-pointer group">
                <CardContent className="p-3">
                    <div className="flex items-center gap-3">
                        <ItemThumbnail 
                            src={item.thumbnail_url} 
                            name={item.name} 
                            size="md" 
                            className="group-hover:scale-105 transition-transform" 
                        />
                        <div className="flex-1 min-w-0">
                            <div className="flex items-center justify-between gap-1">
                                <h4 className="font-semibold text-sm truncate">{item.name}</h4>
                                {item.quantity > 1 && (
                                    <Badge variant="secondary" className="px-1 py-0 h-4 text-[10px]">
                                        x{item.quantity}
                                    </Badge>
                                )}
                            </div>
                            <div className="flex items-center justify-between mt-1">
                                <p className="text-xs text-muted-foreground">{formatRAP(item.rap)}</p>
                                {item.value_change !== undefined && (
                                    <Badge 
                                        variant={getChangeBadgeVariant(item.value_change)} 
                                        className="px-1 py-0 h-4 text-[9px]"
                                    >
                                        {item.value_change >= 0 ? '+' : ''}{item.value_change.toLocaleString()}
                                    </Badge>
                                )}
                            </div>
                            <div className="flex items-center gap-1 mt-1">
                                {item.is_limited_unique && (
                                    <Badge variant="warning" className="px-1 py-0 h-3 text-[8px] bg-yellow-500 text-white border-0">
                                        Unique
                                    </Badge>
                                )}
                                {item.serial_number && (
                                    <span className="text-[10px] text-muted-foreground font-medium">
                                        #{item.serial_number}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </Link>
    );
}

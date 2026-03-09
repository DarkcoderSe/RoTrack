import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { cn } from "@/lib/utils";

interface ItemThumbnailProps {
    src?: string | null;
    name: string;
    size?: 'sm' | 'md' | 'lg' | 'xl';
    className?: string;
}

export default function ItemThumbnail({ src, name, size = 'md', className }: ItemThumbnailProps) {
    const initials = name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

    const sizeClasses = {
        sm: 'h-8 w-8 text-[10px]',
        md: 'h-12 w-12 text-xs',
        lg: 'h-16 w-16 text-sm',
        xl: 'h-24 w-24 text-lg',
    };

    return (
        <Avatar className={cn(sizeClasses[size], "rounded-md", className)}>
            {src && <AvatarImage src={src} alt={name} className="object-cover" />}
            <AvatarFallback className="rounded-md bg-linear-to-br from-gray-100 to-gray-300 dark:from-gray-800 dark:to-gray-950">
                {initials}
            </AvatarFallback>
        </Avatar>
    );
}

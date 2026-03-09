import { Button } from "@/components/ui/button";
import { formatRelativeTime } from "@/lib/formatters";
import { RefreshCwIcon } from "lucide-react";
import { useState, useEffect, useCallback } from "react";
import axios from "axios";
import { Badge } from "@/components/ui/badge";

interface SyncButtonProps {
    syncStatus: 'idle' | 'syncing' | 'success' | 'failed' | 'private';
    lastSyncedAt: string | null;
    onSyncComplete?: (data: any) => void;
    className?: string;
}

export default function SyncButton({
    syncStatus: initialSyncStatus,
    lastSyncedAt,
    onSyncComplete,
    className,
}: SyncButtonProps) {
    const [status, setStatus] = useState(initialSyncStatus);
    const [loading, setLoading] = useState(initialSyncStatus === 'syncing');

    const pollStatus = useCallback(async () => {
        try {
            const response = await axios.get('/portfolio/sync/status');
            setStatus(response.data.status);

            if (response.data.status !== 'syncing') {
                setLoading(false);
                if (onSyncComplete) onSyncComplete(response.data);
            } else {
                setTimeout(pollStatus, 3000);
            }
        } catch (error) {
            console.error('Failed to poll sync status:', error);
            setLoading(false);
            setStatus('failed');
        }
    }, [onSyncComplete]);

    useEffect(() => {
        if (status === 'syncing') {
            setLoading(true);
            pollStatus();
        }
    }, [status, pollStatus]);

    const handleSync = async () => {
        if (loading) return;

        setLoading(true);
        setStatus('syncing');

        try {
            await axios.post('/portfolio/sync');
            pollStatus();
        } catch (error: any) {
            setLoading(false);
            setStatus('failed');
            console.error('Sync failed:', error);
            
            if (error.response?.status === 429) {
                alert(error.response.data.message);
            }
        }
    };

    const getStatusBadge = () => {
        const variants: Record<string, string> = {
            idle: "bg-gray-500",
            syncing: "bg-blue-500 animate-pulse",
            success: "bg-green-500",
            failed: "bg-red-500",
            private: "bg-orange-500",
        };

        return (
            <Badge className={`${variants[status]} text-white border-0 capitalize ml-2`}>
                {status}
            </Badge>
        );
    };

    return (
        <div className={`flex flex-col items-end gap-1 ${className}`}>
            <div className="flex items-center gap-2">
                {status !== 'idle' && getStatusBadge()}
                <Button 
                    variant="outline" 
                    size="sm" 
                    onClick={handleSync} 
                    disabled={loading}
                    className="h-8"
                >
                    <RefreshCwIcon className={`mr-2 h-3.5 w-3.5 ${loading ? 'animate-spin' : ''}`} />
                    {loading ? 'Syncing...' : 'Sync Now'}
                </Button>
            </div>
            <p className="text-[10px] text-muted-foreground">
                Last sync: {formatRelativeTime(lastSyncedAt)}
            </p>
        </div>
    );
}

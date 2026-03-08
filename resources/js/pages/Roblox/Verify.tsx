import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import AppLayout from '@/layouts/app-layout';
import { Head, useForm, router } from '@inertiajs/react';
import { CheckCircle2, Copy, ExternalLink, RefreshCcw, ShieldCheck, User } from 'lucide-react';
import { useEffect, useState, useCallback } from 'react';
import { BreadcrumbItem } from '@/types';
import { generate } from '@/routes/roblox/token';
import { post as verifyPostRoute } from '@/routes/roblox/verify';

interface Props {
    activeToken?: {
        token: string;
        expires_at: string;
    } | null;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Roblox Verification',
        href: '/roblox/verify',
    },
];

export default function Verify({ activeToken }: Props) {
    const [step, setStep] = useState(activeToken ? 2 : 1);
    const [copied, setCopied] = useState(false);
    const [timeLeft, setTimeLeft] = useState<string>('');

    const { data, setData, post, processing, errors, reset } = useForm({
        roblox_username: '',
    });

    const calculateTimeLeft = useCallback(() => {
        if (!activeToken?.expires_at) return;

        const difference = +new Date(activeToken.expires_at) - +new Date();
        
        if (difference > 0) {
            const minutes = Math.floor((difference / 1000 / 60) % 60);
            const seconds = Math.floor((difference / 1000) % 60);
            setTimeLeft(`${minutes}:${seconds < 10 ? '0' : ''}${seconds}`);
        } else {
            setTimeLeft('Expired');
        }
    }, [activeToken]);

    useEffect(() => {
        if (activeToken) {
            calculateTimeLeft();
            const timer = setInterval(calculateTimeLeft, 1000);
            return () => clearInterval(timer);
        }
    }, [activeToken, calculateTimeLeft]);

    const handleCopy = () => {
        if (activeToken) {
            navigator.clipboard.writeText(activeToken.token);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        }
    };

    const handleGenerateToken = () => {
        router.post(generate().url, {}, {
            onSuccess: () => setStep(2),
        });
    };

    const handleVerify = (e: React.FormEvent) => {
        e.preventDefault();
        post(verifyPostRoute().url);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Roblox Verification" />

            <div className="max-w-2xl mx-auto py-8">
                <div className="mb-8 text-center">
                    <h1 className="text-3xl font-bold tracking-tight">Verify Your Roblox Account</h1>
                    <p className="text-muted-foreground mt-2">Connect your Roblox account to start tracking your portfolio.</p>
                </div>

                {/* Stepper */}
                <div className="flex items-center justify-between mb-8 relative">
                    <div className="absolute top-1/2 left-0 right-0 h-0.5 bg-muted -z-10 -translate-y-1/2" />
                    {[1, 2, 3].map((s) => (
                        <div key={s} className="flex flex-col items-center">
                            <div 
                                className={`w-10 h-10 rounded-full flex items-center justify-center border-2 bg-background transition-colors ${
                                    step >= s ? 'border-primary text-primary font-bold' : 'border-muted text-muted-foreground'
                                }`}
                            >
                                {step > s ? <CheckCircle2 className="w-6 h-6" /> : s}
                            </div>
                            <span className={`text-xs mt-2 font-medium ${step >= s ? 'text-primary' : 'text-muted-foreground'}`}>
                                {s === 1 ? 'Username' : s === 2 ? 'Add Code' : 'Verify'}
                            </span>
                        </div>
                    ))}
                </div>

                <Card className="w-full">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            {step === 1 && <><User className="w-5 h-5" /> Step 1: Enter Username</>}
                            {step === 2 && <><ShieldCheck className="w-5 h-5" /> Step 2: Add Code to Profile</>}
                            {step === 3 && <><CheckCircle2 className="w-5 h-5" /> Step 3: Complete Verification</>}
                        </CardTitle>
                        <CardDescription>
                            {step === 1 && "Provide your Roblox username exactly as it appears on your profile."}
                            {step === 2 && "Copy the code below and paste it anywhere in your Roblox profile description."}
                            {step === 3 && "Make sure you've saved your Roblox profile before clicking verify."}
                        </CardDescription>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        {step === 1 && (
                            <div className="space-y-4">
                                <div className="space-y-2">
                                    <Label htmlFor="roblox_username">Roblox Username</Label>
                                    <Input
                                        id="roblox_username"
                                        placeholder="e.g. RobloxPlayer123"
                                        value={data.roblox_username}
                                        onChange={(e) => setData('roblox_username', e.target.value)}
                                        disabled={processing}
                                        autoComplete="off"
                                    />
                                    {errors.roblox_username && (
                                        <p className="text-sm font-medium text-destructive">{errors.roblox_username}</p>
                                    )}
                                </div>
                                <Button 
                                    className="w-full" 
                                    onClick={() => data.roblox_username ? setStep(2) : null}
                                    disabled={!data.roblox_username}
                                >
                                    Continue to Step 2
                                </Button>
                            </div>
                        )}

                        {step === 2 && (
                            <div className="space-y-6">
                                {!activeToken ? (
                                    <div className="text-center p-8 bg-muted/30 rounded-lg border-2 border-dashed border-muted">
                                        <p className="text-muted-foreground mb-4">No active token found.</p>
                                        <Button onClick={handleGenerateToken} disabled={processing}>
                                            Generate Verification Token
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="space-y-6">
                                        <div className="p-6 bg-muted/50 rounded-lg border border-muted text-center space-y-4">
                                            <p className="text-sm font-medium text-muted-foreground">Your Verification Code:</p>
                                            <div className="flex items-center justify-center gap-2">
                                                <code className="text-3xl font-mono font-bold tracking-wider px-4 py-2 bg-background border rounded-md shadow-sm">
                                                    {activeToken.token}
                                                </code>
                                                <Button size="icon" variant="outline" onClick={handleCopy} className="shrink-0">
                                                    <Copy className={`w-4 h-4 transition-transform ${copied ? 'scale-125 text-green-500' : ''}`} />
                                                </Button>
                                            </div>
                                            {copied && <p className="text-xs text-green-600 font-medium">Copied to clipboard!</p>}
                                        </div>

                                        <div className="flex items-center justify-between p-4 bg-muted/30 rounded-md border border-muted">
                                            <div className="flex flex-col">
                                                <span className="text-xs text-muted-foreground">Token expires in:</span>
                                                <span className={`text-lg font-mono font-bold ${timeLeft === 'Expired' ? 'text-destructive' : 'text-primary'}`}>
                                                    {timeLeft}
                                                </span>
                                            </div>
                                            <Button variant="ghost" size="sm" onClick={handleGenerateToken} disabled={processing} className="gap-2">
                                                <RefreshCcw className={`w-4 h-4 ${processing ? 'animate-spin' : ''}`} />
                                                Regenerate
                                            </Button>
                                        </div>

                                        <div className="space-y-4">
                                            <h4 className="font-semibold text-sm">Instructions:</h4>
                                            <ol className="list-decimal list-inside space-y-2 text-sm text-muted-foreground">
                                                <li>Go to your <a href="https://www.roblox.com/my/account#!/info" target="_blank" rel="noopener noreferrer" className="text-primary hover:underline inline-flex items-center gap-1">Roblox Profile Settings <ExternalLink className="w-3 h-3" /></a>.</li>
                                                <li>Find the <span className="font-semibold text-foreground">"About"</span> or <span className="font-semibold text-foreground">"Description"</span> section.</li>
                                                <li>Paste the code above anywhere in the box.</li>
                                                <li>Click <span className="font-semibold text-foreground">Save</span> on Roblox.</li>
                                                <li>Return here and click verify.</li>
                                            </ol>
                                        </div>

                                        <div className="flex gap-4">
                                            <Button variant="outline" className="flex-1" onClick={() => setStep(1)}>
                                                Back
                                            </Button>
                                            <Button 
                                                className="flex-1" 
                                                onClick={() => setStep(3)}
                                                disabled={timeLeft === 'Expired'}
                                            >
                                                Next: Verify
                                            </Button>
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}

                        {step === 3 && (
                            <form onSubmit={handleVerify} className="space-y-6">
                                <Alert className="bg-primary/5 border-primary/20">
                                    <ShieldCheck className="h-4 w-4 text-primary" />
                                    <AlertTitle>Almost there!</AlertTitle>
                                    <AlertDescription>
                                        We'll check the profile description for <span className="font-bold text-foreground">{data.roblox_username}</span> for the verification code.
                                    </AlertDescription>
                                </Alert>

                                <div className="space-y-4">
                                    <div className="flex items-center gap-4 p-4 border rounded-lg bg-muted/30">
                                        <div className="w-12 h-12 rounded-full bg-muted flex items-center justify-center">
                                            <User className="w-6 h-6 text-muted-foreground" />
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground uppercase font-semibold">Ready to verify:</p>
                                            <p className="font-bold text-lg">{data.roblox_username}</p>
                                        </div>
                                    </div>
                                </div>

                                {errors.roblox_username && (
                                    <Alert variant="destructive">
                                        <AlertDescription>{errors.roblox_username}</AlertDescription>
                                    </Alert>
                                )}

                                <div className="flex gap-4">
                                    <Button variant="outline" className="flex-1" onClick={() => setStep(2)} disabled={processing}>
                                        Back to Token
                                    </Button>
                                    <Button type="submit" className="flex-1 gap-2" disabled={processing || timeLeft === 'Expired'}>
                                        {processing ? (
                                            <RefreshCcw className="w-4 h-4 animate-spin" />
                                        ) : (
                                            <ShieldCheck className="w-4 h-4" />
                                        )}
                                        {processing ? 'Checking Roblox...' : 'Verify My Account'}
                                    </Button>
                                </div>
                            </form>
                        )}
                    </CardContent>
                    <CardFooter className="bg-muted/30 border-t p-4 flex justify-center">
                        <p className="text-xs text-muted-foreground text-center">
                            By linking your account, you agree to allow RoTrack to access your public Roblox profile information.
                        </p>
                    </CardFooter>
                </Card>
            </div>
        </AppLayout>
    );
}

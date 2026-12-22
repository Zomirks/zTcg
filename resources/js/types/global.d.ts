import type { Auth } from '@/types/auth';
import type { ProductConditionEnum, ProductTypeEnum } from '@/types/models';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            enums: {
                productTypes: ProductTypeEnum[];
                productConditions: ProductConditionEnum[];
            };
            flash: {
                success: string | null;
                error: string | null;
            };
            [key: string]: unknown;
        };
    }
}

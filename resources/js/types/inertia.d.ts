import type { ProductTypeEnum, ProductConditionEnum } from '@/types/models';

declare module '@inertiajs/core' {
    interface PageProps {
        enums: {
            productTypes: ProductTypeEnum[];
            productConditions: ProductConditionEnum[];
        };
        flash: {
            success: string | null;
            error: string | null;
        };
    }
}

export interface QuoteRequest {
    carBrand: string,
    carYear: number,
    driverAge: number,
    postcode: string,
    deductible: Deductible,
}

export type Deductible = 0 | 150 | 300 | 500 | 1000;

export interface QuoteResult {
    "id": number,
    "name": string,
    "provider": string,
    "basePrice": number,
    "deductible": Deductible,
    "price": number
    "quoteResultId": number
}

export interface QuoteResponse {
    "quoteId": number,
    "results": QuoteResult[]
}
export type SortBy = "ASC_price" | "DSC_price" | "ASC_deductibles" | "DSC_deductibles" | "ASC_provider" | "DSC_provider";

/*
{
    "quoteId": 16,
    "results": [
        {
            "id": 23,
            "name": "Spar",
            "provider": "HUK",
            "basePrice": 19900,
            "deductible": 1000,
            "price": 16417.5
        }
    ]
}
*/

export interface contractFormData {
    "firstName": string,
    "lastName": string,
    "phone": string,
    "email": string,
    'quoteResultId': number,
    "paymentInterval": 1 | 4 | 12;
}

export interface contractSuccessData {
    'contractNumber': string,
    'yearlyPremium': number,
    'status': contractStatus
}
export type contractStatus = "Active" | "Inactive";
export interface Installment {
    amountCents: number;
    dueDate: string;        // JSON has no date type, "2027-01-28" arrives as a string
    paid: boolean;
}

export interface ContractDetailData {
    contractNumber: string;
    yearlyPremium: number;
    status: string;
    paymentInterval: 1 | 4 | 12;
    createdAt: string;
    installments: Installment[];
}

export interface claimsForm {
    contractNumber: string;
    damageType: damageTypes;
    claimedAmountCents: number;
    damageDate: string;
    description: string | null;
}

export type damageTypes = typeof DAMAGE_TYPES[number];
export const DAMAGE_TYPES = ["Storm", "Fire", "Water", "Burglary"] as const;

export interface claimDetails {
    id: number,
    status: claimStatus,
    claimedAmountCents: number,
    payout: number | null,
    damageType: damageTypes,
    description: string | null,
    damageDate: string
}
export type claimStatus = typeof claimStatusType[number];
export interface claimStatusInterface {
    updateStatusTo: claimStatus
}
export const claimStatusType = ["Reported", "In Progress", "Accepted", "Rejected"] as const;
export const updateClaimStatusType = [ "In Progress", "Accepted", "Rejected"] as const;
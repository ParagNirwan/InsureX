export interface QuoteRequest{
    carBrand: string,
    carYear: number,
    driverAge:number,
    postcode:string,
    deductible: Deductible,
}

export type Deductible = 0|150|300|500|1000;

export interface QuoteResult {
    "id":number,
    "name":string,
    "provider":string,
    "basePrice":number,
    "deductible" : Deductible,
    "price":number
}

export interface QuoteResponse{
    "quoteId":number,
    "results":QuoteResult[]
}
export type SortBy = "ASC_price"|"DSC_price"|"ASC_deductibles"|"DSC_deductibles"|"ASC_provider"|"DSC_provider"; 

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
        },
        {
            "id": 24,
            "name": "Aktiv",
            "provider": "DEVK",
            "basePrice": 22900,
            "deductible": 500,
            "price": 20152
        },
        {
            "id": 21,
            "name": "Classic",
            "provider": "HUK",
            "basePrice": 24900,
            "deductible": 500,
            "price": 21912
        },
        {
            "id": 22,
            "name": "Plus",
            "provider": "HUK",
            "basePrice": 28900,
            "deductible": 300,
            "price": 28611
        },
        {
            "id": 25,
            "name": "Komfort",
            "provider": "DEVK",
            "basePrice": 27900,
            "deductible": 150,
            "price": 29155.5
        },
        {
            "id": 19,
            "name": "Komfort",
            "provider": "Allianz",
            "basePrice": 34900,
            "deductible": 300,
            "price": 34551
        },
        {
            "id": 18,
            "name": "Basis",
            "provider": "Allianz",
            "basePrice": 31900,
            "deductible": 0,
            "price": 35090
        },
        {
            "id": 26,
            "name": "Diskomfort",
            "provider": "DEVK",
            "basePrice": 37900,
            "deductible": 300,
            "price": 37521
        },
        {
            "id": 20,
            "name": "Premium",
            "provider": "Allianz",
            "basePrice": 42900,
            "deductible": 150,
            "price": 44830.5
        }
    ]
}
*/
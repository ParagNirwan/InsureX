export interface QuoteRequest{
    carBrand: string,
    carYear: number,
    driverAge:number,
    postcode:string,
    deductible: Deductible,
}

export type Deductible = 0|150|300|500|1000;
# IPS PGW API Description

Source: IPS PGW Service Specification 1.5 (PDF), last updated August 18, 2025.

Authors: Bojan Dornik, Dušan Vuković, Vojislav Milenković

## 1. Document Control

### 1.1 Change Record

| Date       | Author                             | Version | Change Reference                         |
|------------|------------------------------------|---------|------------------------------------------|
| 01.04.2022 | Bojan Dornik, Dušan Vuković        | 1.1     |                                          |
| 23.05.2022 | Bojan Dornik, Dušan Vuković        | 1.2     | Refund Request                           |
| 22.09.2023 | Bojan Dornik, Dušan Vuković        | 1.3     | Check status request                     |
| 11.10.2023 | Bojan Dornik, Dušan Vuković        | 1.4     | Check status request, new parameter `paymentReference` |
| 03.04.2025 | Vojislav Milenković                | 1.5     | Business Flow                            |
| 15.08.2025 | Bojan Dornik                       | 1.6     | Callback request                         |

## 2. Payment Flow

### Step 1

- The Merchant server generates a token and sends all required authorization data to Payten using the Generate service (3.1).
- The Payten server validates the token and returns the corresponding response to the Merchant.
- The Merchant server sends an Authorization Request (3.2) containing transaction details.
- The Payten server responds with a redirection URL.

### Step 2

- The Merchant redirects the customer to a page where the QR code is displayed.

### Step 3

Based on the payment status, Payten redirects the customer to the URL provided in the Authorization Request (3.2):

- Successful Payment page
- Unsuccessful Payment page
- Canceled Payment page

### Step 4.1

- After redirection, or if no redirection occurs within a certain time, the Merchant should call the Check Status method (3.4).
- To check the status, the Merchant sends a request containing TID, Amount, and Order ID.
- In response, the Merchant receives the current transaction status and a payment reference.

### Step 4.2

- Alternatively, the PGW may send a callback request (4.1) containing the transaction status to the URL specified in the Authorization Request (3.2).

## 3. Merchant to PGW Services Description

### 3.1 Generate

The Generate service request is a prerequisite and must be executed before using any other service. Each response contains the token expiry time (default: 1 hour). After this period, a new token must be generated. The session token must be included in the header of every subsequent service request.

- Service: `/res/v1/generateToken`
- Method: `POST`

Request parameters:

| Name     | Description     | Mandatory/Optional | Type |
|----------|-----------------|--------------------|------|
| `userId` | User identifier | M                  | 64an |
| `tid`    | Terminal ID     | M                  | 8n   |

Request example:

```json
{
    "userId": "testUser",
    "tid": "TID12345"
}
```

Response parameters:

| Name              | Description                                           | Mandatory/Optional | Type |
|-------------------|-------------------------------------------------------|--------------------|------|
| `sessionToken`    | Token value                                           | M                  | 128an |
| `tokenExpiryTime` | Expiry time after which a new token must be generated | M                  | 4n   |

After token generation has succeeded, the header of every subsequent request must include the token:

```
Authorization: Bearer xxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

The request headers in the PDF example (an image there, not text) are:

| Header                    | Value                                  |
|---------------------------|----------------------------------------|
| `Content-Type`            | `application/json`                     |
| `Authorization`           | `Bearer <token>` (the `sessionToken`)  |
| `Terminal-Identification` | the terminal ID, for example `TG236972` |

### 3.2 Authorization Request

Service used to initiate and register a payment transaction.

- Service: `/ips/v2/eCommerce`
- Method: `POST`

| Name             | Description                                              | Request (M/O) | Response (M/O) |
|------------------|----------------------------------------------------------|---------------|----------------|
| `tid`            | Terminal identification                                  | M             |                |
| `amount`         | Order amount                                             | M             |                |
| `orderId`        | Order identification                                     | M             |                |
| `successSiteURL` | URL to navigate after success transaction with unique ID | M             |                |
| `failSiteURL`    | URL to navigate after unsuccessful transaction with unique ID | M        |                |
| `cancelSiteURL`  | URL to navigate after canceled transaction with unique ID | M            |                |
| `callbackURL`    | Callback URL                                             | O             |                |
| `qrCodeURL`      | URL to the QR code site                                  |               | M              |

Request example:

```json
{
    "tid":"1111111",
    "amount":"1500.00",
    "orderId":"GH123543",
    "successSiteURL":"http://ananas/successPaymentURL?id=i9hxdOP7oVTFXhm91DExyQ",
    "failSiteURL":"http://ananas/unseccessfulPaymentURL?id=qjLbmmH0yyIJIKoeF27gkA",
    "cancelSiteURL":"http://ananas/canceledPaymentURL?id=DggoiZ3GWrARwGeIOq2hsg",
    "callbackURL":"http://ananas/callbackURL"
}
```

Response example:

```json
{
    "qrCodeURL":"http://paytenServer?transactionId=lksdlkh23432ds"
}
```

### 3.3 Refund Request

Service used to process a refund for a payment transaction.

- Service: `/ips/v2/refund`
- Method: `POST`

| Name           | Description             | Request (M/O) | Response (M/O) |
|----------------|-------------------------|---------------|----------------|
| `tid`          | Terminal identification | M             |                |
| `amount`       | Order amount            | M             |                |
| `orderId`      | Order identification    | M             |                |
| `responseCode` | Response code           |               | M              |

Request example:

```json
{
    "tid":"1111111",
    "amount":"1500.00",
    "orderId":"GH123543"
}
```

Response example:

```json
{
    "responseCode":"00"
}
```

### 3.4 Check Request Status

Service for checking payment status.

- Service: `/ips/v2/checkStatus`
- Method: `POST`

| Name               | Description                 | Request (M/O) | Response (M/O) |
|--------------------|-----------------------------|---------------|----------------|
| `tid`              | Terminal identification     | M             |                |
| `amount`           | Order amount                | M             |                |
| `orderId`          | Order identification        | M             |                |
| `responseCode`     | Response code               |               | M              |
| `paymentReference` | paymentReference (e2e)      |               | M              |

Request example:

```json
{
    "tid":"1111111",
    "amount":"1500.00",
    "orderId":"GH123543"
}
```

Response example:

```json
{
    "responseCode":"00",
    "paymentReference":"TEST000123155000011"
}
```

## 4. PGW to Merchant Services Description

### 4.1 Callback Request

The callback request contains details about the transaction status. The merchant server must respond with HTTP 200 (OK) to acknowledge successful receipt of the callback request.

- Service: `/{callbackURL}`
- Method: `POST`

| Name               | Description             | Request (M/O) | Response (M/O) |
|--------------------|-------------------------|---------------|----------------|
| `tid`              | Terminal identification | M             |                |
| `amount`           | Order amount            | M             |                |
| `orderId`          | Order identification    | M             |                |
| `responseCode`     | Response code           | M             |                |
| `paymentReference` | paymentReference (e2e)  | M             |                |

Request example:

```json
{
    "tid":"1111111",
    "amount":"1500.00",
    "orderId":"GH123543",
    "responseCode":"00",
    "paymentReference":"TEST000123155000011"
}
```

## 5. Open and Closed Issues

### 5.1 Open Issues

None listed.

### 5.2 Closed Issues

None listed.

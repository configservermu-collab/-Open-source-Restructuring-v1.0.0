SET ANSI_NULLS ON
SET QUOTED_IDENTIFIER ON
SET ANSI_PADDING ON

CREATE TABLE [dbo].[WEBENGINE_PAYMENT_CREDIT_LEDGER](
    [provider] [varchar](20) NOT NULL,
    [transaction_id] [varchar](100) NOT NULL,
    [config_id] [int] NOT NULL,
    [account_identifier] [varchar](255) NOT NULL,
    [credit_amount] [int] NOT NULL,
    [created_at] [datetime2](0) NOT NULL CONSTRAINT [DF_WEBENGINE_PAYMENT_CREDIT_LEDGER_created_at] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_WEBENGINE_PAYMENT_CREDIT_LEDGER] PRIMARY KEY CLUSTERED ([provider] ASC, [transaction_id] ASC)
) ON [PRIMARY]

SET ANSI_PADDING OFF

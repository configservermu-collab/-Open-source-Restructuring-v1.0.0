
/****** Object:  Table [dbo].[WEBENGINE_GIFT_CODE]    Script Date: 29/07/2025 19:39:15 ******/
SET ANSI_NULLS ON

SET QUOTED_IDENTIFIER ON

SET ANSI_PADDING ON

CREATE TABLE [dbo].[WEBENGINE_GIFT_CODE](
	[id] [int] IDENTITY(1,1) NOT NULL,
	[TypeCode] [int] NOT NULL,
	[Codigo] [varchar](50) NOT NULL,
	[UsedMax] [int] NOT NULL,
	[UsedActual] [int] NOT NULL,
	[pLevel] [int] NOT NULL,
	[Niveles] [int] NOT NULL,
	[Resets] [int] NOT NULL,
	[MResets] [int] NOT NULL,
	[VipType] [int] NOT NULL,
	[VipDays] [int] NOT NULL,
	[TypeCoin] [varchar](15) NOT NULL,
	[Coins] [int] NOT NULL,
	[Usuario] [varchar](10) NOT NULL,
	[Personaje] [varchar](10) NOT NULL,
	[DarItem] [int] NOT NULL,
	[TypeWare] [int] NOT NULL,
	[iName] [varchar](100) NOT NULL,
	[iGroup] [int] NOT NULL,
	[iIndex] [int] NOT NULL,
	[iLevel] [int] NOT NULL
) ON [PRIMARY]


SET ANSI_PADDING OFF

SET IDENTITY_INSERT [dbo].[WEBENGINE_GIFT_CODE] ON 

SET IDENTITY_INSERT [dbo].[WEBENGINE_GIFT_CODE] OFF



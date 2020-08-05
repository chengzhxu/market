#20200805
配置添加
wxAppId buguyunyu

sql
ALTER TABLE `market`.`market_campaign_push_msg` ADD COLUMN `msg_template_id` INT(10) NULL COMMENT '推送模板id' AFTER `msg_template`;
2、创建表
`market_wechat_push_rule`
`market_wechat_push_template`



# 20200720
1、配置小B redis nhcpb
2、.env
UPLOD_BUCKET=ylyoss-dev-app
CONSUMER_APP_ID=wx3974f739033844bc
NHCPB_APP_ID=wx3974f739033844bc

3、
ALTER TABLE `market`.`market_order_goods` ADD COLUMN `is_wyeth_new_customer` TINYINT(1) DEFAULT 0 NULL COMMENT '是否惠氏新客' AFTER `add_jifen_response`;

4、创建pc佣金表
CREATE TABLE `market_pc_commission` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `order_sn` varchar(50) NOT NULL COMMENT '订单编号',
  `goods_id` int(10) NOT NULL COMMENT '商品id',
  `commission_money` decimal(10,2) NOT NULL COMMENT '分佣金额',
  `user_account_id` varchar(30) NOT NULL COMMENT '分销人id',
  `agent_role` varchar(15) NOT NULL COMMENT '分销商角色, HCP:医生,XiaoB:小b',
  `source_origin` varchar(15) NOT NULL COMMENT '来源商城',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4

5、删除redis market:urole:



3、小b推文不对，待查

# 20200628
## .env添加APP.TOKEN
## ALTER TABLE `market`.`market_campaign_push_log` DROP COLUMN `account_id`;
## PushMsg 改大写
## 添加数据表

``` sql
CREATE TABLE `market_order_goods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `goods_id` varchar(30) NOT NULL COMMENT '商品编号',
  `goods_num` int(10) NOT NULL COMMENT '商品数量',
  `order_sn` varchar(30) NOT NULL COMMENT '订单编号',
  `order_source` varchar(30) NOT NULL COMMENT '订单来源',
  `consumer_unionid` varchar(32) DEFAULT '' COMMENT '消费者unionid',
  `consumer_account_id` bigint(20) DEFAULT '0' COMMENT '消费者account_id',
  `total_jifen` int(10) DEFAULT '0' COMMENT '商品总学分',
  `commission_log_id` int(11) DEFAULT '0' COMMENT '互动关系id -1:自购',
  `commission_time` datetime DEFAULT NULL COMMENT '互动关系创建时间',
  `doctor_account_id` bigint(20) DEFAULT '0' COMMENT '医生account_id',
  `is_effective_commission` tinyint(1) DEFAULT '0' COMMENT '是否有效互动关系 0：否，1：是',
  `add_jifen_response` varchar(255) DEFAULT '' COMMENT '添加积分结果',
  `remark` varchar(255) DEFAULT '' COMMENT '备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '记录创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
```



# 营销中台
## 系统code：300，错误码统一用300****
